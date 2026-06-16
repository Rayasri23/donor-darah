<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\NodesImport;
use App\Imports\EdgesImport;

class AdminImportController extends Controller
{
    // POST /api/admin/import-map (multipart/form-data file=excel)
    public function importMap(Request $request)
    {
        $request->validate(['file'=>'required|file']);
        $path = $request->file('file')->getRealPath();

        // expects sheets: "nodes" and "edges"
        Excel::import(new NodesImport, $request->file('file'), null, \Maatwebsite\Excel\Excel::XLSX);
        Excel::import(new EdgesImport, $request->file('file'), null, \Maatwebsite\Excel\Excel::XLSX);

        // After import, you might want to map node_code -> ids for edges (see import classes)
        return response()->json(['status'=>true,'message'=>'Import started']);
    }
}
