@echo off
REM =========================================
REM Import Kendari Road Network Data
REM =========================================

echo.
echo ========================================
echo  IMPORT DATA JALAN KOTA KENDARI
echo ========================================
echo.

REM Set absolute paths
set "PROJECT_ROOT=c:\Users\HP\OneDrive\Documents\cursor\skripsi\tugasakhirku"
set "SOURCE_NODES=%PROJECT_ROOT%\storage\app\import\nodes_kendari.csv"
set "SOURCE_EDGES=%PROJECT_ROOT%\storage\app\import\edges_kendari.csv"
set "DEST_DIR=%PROJECT_ROOT%\database\data"
set "DEST_NODES=%DEST_DIR%\nodes.csv"
set "DEST_EDGES=%DEST_DIR%\edges.csv"

REM Pindah ke root folder Laravel
cd /d "%PROJECT_ROOT%"

REM Buat folder database\data jika belum ada
if not exist "%DEST_DIR%" (
    echo Creating database\data folder...
    mkdir "%DEST_DIR%"
    echo      OK - Folder created
    echo.
)

REM Cek apakah source files ada
if not exist "%SOURCE_NODES%" (
    echo ERROR: nodes_kendari.csv not found!
    echo Path: %SOURCE_NODES%
    pause
    exit /b 1
)

if not exist "%SOURCE_EDGES%" (
    echo ERROR: edges_kendari.csv not found!
    echo Path: %SOURCE_EDGES%
    pause
    exit /b 1
)

echo [1/4] Copying nodes_kendari.csv...
copy /Y "%SOURCE_NODES%" "%DEST_NODES%"
if %errorlevel% neq 0 (
    echo ERROR: Failed to copy nodes.csv
    pause
    exit /b 1
)
echo      OK - Nodes copied (%DEST_NODES%)

echo.
echo [2/4] Copying edges_kendari.csv...
copy /Y "%SOURCE_EDGES%" "%DEST_EDGES%"
if %errorlevel% neq 0 (
    echo ERROR: Failed to copy edges.csv
    pause
    exit /b 1
)
echo      OK - Edges copied (%DEST_EDGES%)

echo.
echo [3/4] Truncating old data...
php artisan tinker --execute="DB::table('road_edges')->truncate(); DB::table('road_nodes')->truncate(); echo 'Tables truncated\n';"
if %errorlevel% neq 0 (
    echo ERROR: Failed to truncate tables
    echo Make sure Laravel is configured and database is running
    pause
    exit /b 1
)
echo      OK - Old data removed

echo.
echo [4/4] Importing data with RoadSeeder...
php artisan db:seed --class=RoadSeeder
if %errorlevel% neq 0 (
    echo ERROR: Seeder failed
    pause
    exit /b 1
)

echo.
echo ========================================
echo  IMPORT SELESAI!
echo ========================================
echo.
echo Verifying import...
php artisan tinker --execute="echo 'Nodes: ' . App\Models\RoadNode::count() . ' (expected: 57247)\n'; echo 'Edges: ' . App\Models\RoadEdge::count() . ' (expected: 113621)\n';"

echo.
echo ========================================
echo  Data graf Kota Kendari siap digunakan
echo  untuk algoritma Dijkstra!
echo ========================================
echo.
pause
