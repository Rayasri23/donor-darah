<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DonationRequest;
use App\Models\User;
use App\Services\FcmService;

class DonationRequestController extends Controller
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * POST /api/donation-requests
     */
    public function create(Request $request)
    {
        $request->validate([
            'donor_id' => 'required|integer|exists:users,id',
            'message'  => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
            'requester_lat' => 'required|numeric',
            'requester_lng' => 'required|numeric',
            'donor_lat' => 'nullable|numeric',
            'donor_lng' => 'nullable|numeric',
        ]);

        // 🔥 AMBIL USER DARI TOKEN
        $requester = $request->user();

        if (!$requester) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $donation = DonationRequest::create([
            'requester_id' => $requester->id,
            'donor_id'     => $request->donor_id,
            'message'      => $request->message,
            'location'     => $request->location,
            'requester_lat' => $request->requester_lat,
            'requester_lng' => $request->requester_lng,
            'donor_lat' => $request->donor_lat,
            'donor_lng' => $request->donor_lng,
            'status'       => 'pending',
        ]);

        // 🔔 NOTIFIKASI KE DONOR (menggunakan FCM HTTP v1 API)
        try {
            \Log::info('=== DONATION REQUEST CREATED ===', [
                'donation_id' => $donation->id,
                'requester_id' => $requester->id,
                'donor_id' => $request->donor_id,
            ]);

            $donor = User::find($request->donor_id);
            
            if ($donor && $donor->fcm_token) {
                \Log::info('Sending FCM notification', [
                    'donor_name' => $donor->name,
                    'token_prefix' => substr($donor->fcm_token, 0, 20) . '...',
                ]);

                $sent = $this->fcmService->send(
                    $donor->fcm_token,
                    'Permintaan Donor',
                    'Ada permintaan donor darah dari ' . $requester->name,
                    [
                        'type' => 'donation_request',
                        'request_id' => (string) $donation->id,
                        'receiver_id' => (string) $donor->id,
                        'requester_name' => $requester->name,
                        'requester_lat' => (string) $request->requester_lat,
                        'requester_lng' => (string) $request->requester_lng,
                        'donor_lat' => (string) ($request->donor_lat ?? ''),
                        'donor_lng' => (string) ($request->donor_lng ?? ''),
                        'donor_name' => $donor->name,
                        'donor_blood_type' => optional($donor->dataPengguna)->golongan_darah ?? '',
                        'donor_contact' => optional($donor->dataPengguna)->telepon ?? '',
                        'message' => $request->message ?? '',
                        'location' => $request->location ?? ''
                    ]
                );
                \Log::info('FCM v1 notification result', ['donor_id' => $donor->id, 'sent' => $sent]);
            } else {
                \Log::warning('Donor FCM token not found', [
                    'donor_id' => $request->donor_id, 
                    'donor_exists' => $donor ? true : false,
                    'has_token' => $donor ? !empty($donor->fcm_token) : false
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('FCM notification EXCEPTION', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'donation_id' => $donation->id,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Permintaan donor berhasil dikirim',
            'data' => $donation
        ]);
    }



        
    

    /**
     * POST /api/donation-requests/{id}/respond
     */
    public function respond(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected',
            'donor_lat' => 'nullable|numeric',
            'donor_lng' => 'nullable|numeric'
        ]);

        $donation = DonationRequest::findOrFail($id);
        $donation->status = $request->status;
        
        // Update donor GPS if provided (when accepting)
        if ($request->status === 'accepted' && $request->has('donor_lat') && $request->has('donor_lng')) {
            $donation->donor_lat = $request->donor_lat;
            $donation->donor_lng = $request->donor_lng;
            \Log::info('Donor GPS updated', [
                'request_id' => $id,
                'donor_lat' => $request->donor_lat,
                'donor_lng' => $request->donor_lng
            ]);
        }
        
        $donation->save();

        // 🔔 NOTIFIKASI KE REQUESTER (menggunakan FCM HTTP v1 API)
        $requester = $donation->requester;
        if ($requester && $requester->fcm_token) {
            $sent = $this->fcmService->send(
                $requester->fcm_token,
                'Jawaban Permintaan Donor',
                "Permintaan donor Anda {$donation->status}",
                [
                    'type' => 'donation_response',
                    'request_id' => (string) $donation->id,
                    'receiver_id' => (string) $requester->id,
                    'status' => $donation->status
                ]
            );
            \Log::info('FCM v1 response notification result', ['requester_id' => $requester->id, 'sent' => $sent]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Status permintaan diperbarui',
            'data'    => $donation
        ]);
    }

    /**
     * GET /api/donation-requests
     */
    public function index(Request $request)
    {
        $userId = $request->query('user_id');

        $query = DonationRequest::with(['requester', 'donor'])
            ->orderBy('created_at', 'desc');

        if ($userId) {
            $query->where(function ($q) use ($userId) {
                $q->where('requester_id', $userId)
                  ->orWhere('donor_id', $userId);
            });
        }

        return response()->json([
            'status' => true,
            'data'   => $query->get()
        ]);
    }

    /**
     * GET /api/donation-requests/{id}
     */
    public function show($id)
    {
        $donation = DonationRequest::with(['requester.dataPengguna', 'donor.dataPengguna'])->findOrFail($id);
        
        // Get donor info with fallbacks
        $donorName = $donation->donor->dataPengguna->nama ?? $donation->donor->name ?? 'Pendonor';
        $donorBloodType = $donation->donor->dataPengguna->golongan_darah ?? '';
        $donorContact = $donation->donor->dataPengguna->telepon ?? '';
        
        $data = [
            'id' => $donation->id,
            'requester_lat' => (float) $donation->requester_lat,
            'requester_lng' => (float) $donation->requester_lng,
            'donor_lat' => (float) $donation->donor_lat,
            'donor_lng' => (float) $donation->donor_lng,
            'donor_name' => $donorName,
            'donor_blood_type' => $donorBloodType,
            'donor_contact' => $donorContact,
            'route_polyline' => $donation->route_polyline,
        ];
        
        \Log::info('RouteForensic_Backend [GET /show]', [
            'request_id' => $id,
            'requester_id' => $donation->requester_id,
            'has_route_polyline' => !empty($donation->route_polyline),
            'route_length' => strlen($donation->route_polyline ?? '')
        ]);

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    /**
     * PUT /api/donation-requests/{id}/location
     * Update donor's current location for real-time tracking
     */
    public function updateDonorLocation(Request $request, $id)
    {
        $request->validate([
            'donor_lat' => 'required|numeric',
            'donor_lng' => 'required|numeric',
            'route_polyline' => 'nullable|string'
        ]);

        $donation = DonationRequest::findOrFail($id);
        
        // Update donor's current location
        $donation->donor_lat = $request->donor_lat;
        $donation->donor_lng = $request->donor_lng;
        if ($request->has('route_polyline')) {
            $donation->route_polyline = $request->route_polyline;
        }
        $donation->save();

        \Log::info('RouteForensic_Backend [PUT /location]', [
            'request_id' => $id,
            'donor_id' => $donation->donor_id,
            'donor_lat' => $request->donor_lat,
            'donor_lng' => $request->donor_lng,
            'has_route_polyline' => $request->has('route_polyline'),
            'route_length' => strlen($request->route_polyline ?? '')
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Location updated successfully'
        ]);
    }

    /**
     * PUT /api/donation-requests/{id}/status
     * Update donation request status (on_the_way, arrived, completed)
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,accepted,on_the_way,arrived,completed,rejected,cancelled'
        ]);

        $donation = DonationRequest::findOrFail($id);
        $oldStatus = $donation->status;
        $donation->status = $request->status;
        $donation->save();

        \Log::info('Donation status updated', [
            'request_id' => $id,
            'old_status' => $oldStatus,
            'new_status' => $request->status
        ]);

        // Send FCM notification to requester about status change
        if (in_array($request->status, ['on_the_way', 'arrived', 'completed'])) {
            $requester = $donation->requester;
            if ($requester && $requester->fcm_token) {
                $statusMessages = [
                    'on_the_way' => 'Donor sedang menuju lokasi Anda',
                    'arrived' => 'Donor telah tiba di lokasi',
                    'completed' => 'Donasi selesai'
                ];

                $this->fcmService->send(
                    $requester->fcm_token,
                    'Status Permintaan Donor',
                    $statusMessages[$request->status] ?? 'Status updated',
                    [
                        'type' => 'status_update',
                        'request_id' => (string) $donation->id,
                        'status' => $request->status
                    ]
                );
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Status updated successfully',
            'data' => [
                'id' => $donation->id,
                'status' => $donation->status
            ]
        ]);
    }

    /**
     * GET /api/donation-requests/{id}/tracking
     * Get real-time tracking data for donation request
     */
    public function getTrackingData($id)
    {
        $donation = DonationRequest::with(['requester.dataPengguna', 'donor.dataPengguna'])->findOrFail($id);
        
        return response()->json([
            'status' => true,
            'data' => [
                'id' => $donation->id,
                'status' => $donation->status,
                'requester_lat' => (float) $donation->requester_lat,
                'requester_lng' => (float) $donation->requester_lng,
                'donor_lat' => (float) $donation->donor_lat,
                'donor_lng' => (float) $donation->donor_lng,
                'donor_name' => $donation->donor->dataPengguna->nama ?? $donation->donor->name ?? 'Pendonor',
                'donor_blood_type' => $donation->donor->dataPengguna->golongan_darah ?? '',
                'donor_contact' => $donation->donor->dataPengguna->telepon ?? '',
                'requester_name' => $donation->requester->dataPengguna->nama ?? $donation->requester->name ?? 'Requester',
                'updated_at' => $donation->updated_at->toIso8601String()
            ]
        ]);
    }

    /**
     * PUT /api/donation-requests/{id}/complete
     * Mark donation as completed (FASE 6)
     */
    public function complete(Request $request, $id)
    {
        $user = $request->user();
        $donation = DonationRequest::findOrFail($id);
        
        // Only donor can mark as complete
        if ($donation->donor_id !== $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized. Only the donor can complete this donation.'
            ], 403);
        }

        // Check if already completed
        if ($donation->status === 'completed') {
            return response()->json([
                'status' => false,
                'message' => 'Donation already completed'
            ], 400);
        }

        // Update status
        $donation->status = 'completed';
        $donation->completed_at = now();
        $donation->save();

        \Log::info('Donation completed', [
            'request_id' => $id,
            'donor_id' => $user->id,
            'completed_at' => $donation->completed_at
        ]);

        // Send FCM notification to requester
        $requester = $donation->requester;
        if ($requester && $requester->fcm_token) {
            $sent = $this->fcmService->send(
                $requester->fcm_token,
                'Donasi Selesai',
                'Proses donor darah telah selesai. Terima kasih atas partisipasinya!',
                [
                    'type' => 'donation_completed',
                    'request_id' => (string) $donation->id,
                    'donor_name' => $user->name
                ]
            );
            \Log::info('Completion notification sent', ['requester_id' => $requester->id, 'sent' => $sent]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Donasi berhasil diselesaikan',
            'data' => [
                'id' => $donation->id,
                'status' => $donation->status,
                'completed_at' => $donation->completed_at->toIso8601String()
            ]
        ]);
    }
}
