<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Neighborhood;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Carbon\Carbon;

class ExportNeighborhoodUsers extends Command
{
	// php artisan export:neighborhood-users
    protected $signature = 'export:neighborhood-users';
    protected $description = 'Export neighborhood users data to Excel';

    public function handle()
    {
        $this->info('Starting export...');
        
        $neighborhoods = Neighborhood::where('city_id', 143)
            ->where('state_id', 8)
            ->where('country_id', 100)
            ->with(['users' => function($query) {
                // Only get verified users (verified = 1)
                $query->where('verified', 1)
                      ->select('id', 'name', 'first_name', 'last_name', 'email', 'phone_no', 'verified', 'neighborhood_id');
            }])
            ->get(['id', 'name', 'description', 'area', 'city_id', 'state_id', 'country_id']);
        
        if ($neighborhoods->isEmpty()) {
            $this->error('No neighborhoods found with the specified criteria.');
            return;
        }
        
        $this->info('Found ' . $neighborhoods->count() . ' neighborhoods');
        
        // Create new Spreadsheet object
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers - Modified to remove Unverified Users column
        $headers = [
            'Neighborhood ID',
            'Neighborhood Name',
            'Description',
            'Area',
            'Verified Users Count',
            'User Details',
            'Username',
            'Phone No',
            'Email',
            'Verification Status'
        ];
        
        $sheet->fromArray($headers, NULL, 'A1');
        
        // Style header row
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F81BD']
            ]
        ];
        
        $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);
        
        $row = 2; // Start from row 2
        
        foreach ($neighborhoods as $neighborhood) {
            // Count only verified users
            $verifiedUsersCount = $neighborhood->users->count();
            
            // Add neighborhood row
            $sheet->setCellValue('A' . $row, $neighborhood->id);
            $sheet->setCellValue('B' . $row, $neighborhood->name);
            $sheet->setCellValue('C' . $row, $neighborhood->description);
            $sheet->setCellValue('D' . $row, $neighborhood->area);
            $sheet->setCellValue('E' . $row, $verifiedUsersCount);
            $sheet->setCellValue('F' . $row, 'User Details');
            
            // Style neighborhood row
            $sheet->getStyle('A' . $row . ':E' . $row)->getFont()->setBold(true);
            
            $row++;
            
            // Add user header if there are verified users
            if ($neighborhood->users->isNotEmpty()) {
                $sheet->setCellValue('G' . $row, 'Username');
                $sheet->setCellValue('H' . $row, 'Phone No');
                $sheet->setCellValue('I' . $row, 'Email');
                $sheet->setCellValue('J' . $row, 'Verification Status');
                
                $sheet->getStyle('G' . $row . ':J' . $row)->getFont()->setBold(true);
                
                $row++;
                
                // Add user data (only verified users)
                foreach ($neighborhood->users as $user) {
                    $username = $user->name ?? ($user->first_name . ' ' . $user->last_name);
                    
                    $sheet->setCellValue('G' . $row, $username);
                    $sheet->setCellValue('H' . $row, $user->phone_no);
                    $sheet->setCellValue('I' . $row, $user->email);
                    $sheet->setCellValue('J' . $row, 'Verified'); // All users are verified
                    
                    // Color code for verified users (green)
                    $sheet->getStyle('J' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('C6EFCE');
                    
                    $row++;
                }
            } else {
                $sheet->setCellValue('G' . $row, 'No verified users found in this neighborhood');
                $sheet->mergeCells('G' . $row . ':J' . $row);
                $row++;
            }
            
            // Add empty row for separation
            $row++;
        }
        
        // Auto-size columns
        foreach(range('A','J') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }
        
        // Save the file
        $filename = 'neighborhood_verified_users_export_' . Carbon::now()->format('Y_m_d_His') . '.xlsx';
        $filePath = storage_path('app/public/' . $filename);
        
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);
        
        $this->info('Export completed successfully!');
        $this->info('File saved to: ' . $filePath);
        $this->info('URL: ' . asset('storage/' . $filename));
        
        return Command::SUCCESS;
    }
}