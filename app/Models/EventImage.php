<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HidesDeactivatedUserData;
use Illuminate\Support\Facades\Storage;

class EventImage extends Model
{
    use HidesDeactivatedUserData;
    
    protected $fillable = ['event_id', 'user_id', 'image_path'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get file size in bytes
     * 
     * @return int
     */
    public function getFileSizeAttribute()
    {
        // If using public disk
        if (Storage::disk('public')->exists($this->image_path)) {
            return Storage::disk('public')->size($this->image_path);
        }
        
        // If using absolute path in public folder
        $fullPath = public_path($this->image_path);
        if (file_exists($fullPath)) {
            return filesize($fullPath);
        }

        return 0;
    }

    /**
     * Get human-readable file size
     * 
     * @return string
     */
    public function getFormattedSizeAttribute()
    {
        return $this->formatBytes($this->file_size);
    }

    /**
     * Format bytes to human-readable size
     * 
     * @param int $bytes
     * @param int $precision
     * @return string
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        if ($bytes == 0) return '0 B';
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $base = log($bytes, 1024);
        $index = floor($base);
        
        return round(pow(1024, $base - $index), $precision) . ' ' . $units[$index];
    }
}
