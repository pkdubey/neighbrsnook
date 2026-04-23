<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateDocFiles extends Command
{
    protected $signature = 'migrate:doc-files';
    protected $description = 'Move old docmember files to new folders based on filename patterns';

    public function handle()
    {
        $oldFolder = storage_path("app/public/docmember/");

        if (!is_dir($oldFolder)) {
            $this->error("❌ docmember folder not found!");
            return Command::FAILURE;
        }

        $files = scandir($oldFolder);
        $this->info("Total Files Found: " . count($files));

        foreach ($files as $file) {

            if ($file === "." || $file === "..") continue;

            $fullPath = $oldFolder . $file;

            if (!is_file($fullPath)) continue;

            $this->moveFile($file, $fullPath);
        }

        $this->info("✅ File Migration Completed Successfully!");
        return Command::SUCCESS;
    }

    private function moveFile($filename, $fullOldPath)
    {
        // USER PIC
        if (str_starts_with($filename, "BI_")) {
            $newPath = "user_pic/" . $filename;
            Storage::disk('public')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // AADHAAR FRONT
        if (str_starts_with($filename, "UDAF_") && !str_contains($filename, "_B")) {
            $newPath = "documents/aadhar/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }
        
        // AADHAAR BACK
        if (str_starts_with($filename, "UDAB_")) {
            $newPath = "documents/aadhar/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // PASSPORT
        if (str_starts_with($filename, "UPPPF_")) {
            $newPath = "documents/passport/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

          if (str_starts_with($filename, "UDPF_")) {
            $newPath = "documents/passport/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

             if (str_starts_with($filename, "UDPB_")) {
            $newPath = "documents/passport/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // VOTER FRONT
        if (str_starts_with($filename, "UDVF_")) {
            $newPath = "documents/voter_id/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // VOTER BACK
        if (str_starts_with($filename, "UDVB_")) {
            $newPath = "documents/voter_id/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // DRIVING FRONT
        if (str_starts_with($filename, "UDDLF_")) {
            $newPath = "documents/driving_license/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // DRIVING BACK
        if (str_starts_with($filename, "UDDLB_")) {
            $newPath = "documents/driving_license/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // RENT DOCS
        if (str_starts_with($filename, "UDRENT")) {
            $newPath = "documents/rent_docs/" . $filename;
            Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
            $this->log($filename, $newPath);
            return;
        }

        // OTHER DOCS
        $newPath = "documents/others/" . $filename;
        Storage::disk('private')->put($newPath, file_get_contents($fullOldPath));
        $this->log($filename, "documents/others/" . $filename);
    }

    private function log($old, $new)
    {
        $this->info("Moved: {$old} → {$new}");
    }
}
