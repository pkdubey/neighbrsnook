<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NearbyBusiness;
use App\Models\NearbyBusinessCategory;
use App\Models\NearbyBusinessSubcategory;
use App\Models\NearbyBusinessDocument;
use App\Models\NearbyBusinessOffer;
use App\Models\NearbyBusinessGalleryImage;
use App\Models\NearbyDocumentType;
use App\Models\NearbyBusinessMenuCategory;
use App\Models\NearbyBusinessMenu;
use App\Models\NearbyBusinessRate;
use App\Models\NearbyBusinessTariff;
use App\Models\NearbyBusinessHour;
use App\Models\NearbyBusinessSpecialHour;
use App\Models\NearbyOfferImage;
use App\Models\Neighborhood;
use App\Models\User;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NearbyBusinessController extends Controller
{
    public function index(Request $request)
	{
		$query = NearbyBusiness::with([
			'user', 
			'neighborhood', 
			'category', 
			'subcategory', 
			'approver',
			'documents' => function($q) {
				$q->latest();
			},
			'offers', // Changed from 'activeOffers' to 'offers' if relationship exists
			'businessHours'
		]);
		
		// Filter by status
		if ($request->filled('status')) {
			if ($request->status == 'pending') {
				$query->where('status', 0)->where('rejected', 0);
			} elseif ($request->status == 'approved') {
				$query->where('status', 1);
			} elseif ($request->status == 'rejected') {
				$query->where('rejected', 1);
			}
		}
		
		// Filter by category
		if ($request->filled('category_id')) {
			$query->where('category_id', $request->category_id);
		}
		
		// Filter by neighborhood
		if ($request->filled('neighborhood_id')) {
			$query->where('neighborhood_id', $request->neighborhood_id);
		}
		
		// Filter by creator type
		if ($request->filled('created_by_type')) {
			$query->where('created_by_type', $request->created_by_type);
		}
		
		// Search
		if ($request->filled('search')) {
			$search = $request->search;
			$query->where(function($q) use ($search) {
				$q->where('name', 'like', "%{$search}%")
				  ->orWhere('description', 'like', "%{$search}%")
				  ->orWhere('email', 'like', "%{$search}%")
				  ->orWhere('phone', 'like', "%{$search}%")
				  ->orWhereHas('user', function($uq) use ($search) {
					  $uq->where('name', 'like', "%{$search}%");
				  });
			});
		}
		
		$businesses = $query->latest()->paginate(15);
		$categories = NearbyBusinessCategory::where('status', 1)->get();
		$neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
		
		// Calculate stats safely
		$totalBusinesses = NearbyBusiness::count();
		$pendingBusinesses = NearbyBusiness::where('status', 0)->where('rejected', 0)->count();
		$approvedBusinesses = NearbyBusiness::where('status', 1)->count();
		$rejectedBusinesses = NearbyBusiness::where('rejected', 1)->count();
		$adminCreated = NearbyBusiness::where('created_by_type', 'admin')->count();
		$userCreated = NearbyBusiness::where('created_by_type', 'user')->count();
		
		// Calculate open now count (you need to implement this logic)
		$openNow = 0; // Default value
		
		// Calculate documents complete count (you need to implement this logic)
		$documentsComplete = 0; // Default value
		$documentsIncomplete = 0; // Default value
		
		$stats = [
			'total' => $totalBusinesses,
			'pending' => $pendingBusinesses,
			'approved' => $approvedBusinesses,
			'rejected' => $rejectedBusinesses,
			'admin_created' => $adminCreated,
			'user_created' => $userCreated,
			'open_now' => $openNow,
			'documents_complete' => $documentsComplete,
			'documents_incomplete' => $documentsIncomplete
		];
		
		if ($request->ajax()) {
			return view('admin.nearby.partials.businesses-table', compact('businesses'))->render();
		}
		
		return view('admin.nearby.businesses.index', compact('businesses', 'categories', 'neighborhoods', 'stats'));
	}

    public function show($id)
    {
        try {
            $business = NearbyBusiness::with([
                'user', 
                'neighborhood', 
                'category', 
                'subcategory',
                'galleryImages',
                'documents',
                'offers',
                'ratings',
                'reviews',
                'approver',
                'businessHours',
                'menuCategories',
                'menuItems',
                'rates',
                'tariffs'
            ])->findOrFail($id);
            
            \Log::info('Business documents loaded', [
                'business_id' => $id,
                'total_docs' => $business->documents->count(),
                'doc_types' => $business->documents->pluck('document_type')->toArray()
            ]);
            
            $documentTypes = NearbyDocumentType::where('status', 1)
                ->orderBy('sort_order')
                ->get()
                ->map(function($type) use ($business) {
                    $type->uploaded_document = $business->documents
                        ->where('document_type', $type->slug)
                        ->sortByDesc('created_at')
                        ->first();
                    return $type;
                });
            
            return view('admin.nearby.businesses.show', compact('business', 'documentTypes'));
        } catch (\Exception $e) {
            \Log::error('Show page error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json(['error' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()], 500);
        }
    }

    public function create()
    {
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $subcategories = collect();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        $documentTypes = NearbyDocumentType::where('status', 1)->orderBy('sort_order')->get();
        
        return view('admin.nearby.businesses.create', compact('categories', 'subcategories', 'neighborhoods', 'documentTypes'));
    }

    public function store(Request $request)
    {
        \Log::info('Business Store Request Started', ['data' => $request->except(['featured_image', 'gallery_images', 'documents'])]);
        
        // Remove empty file inputs
        if ($request->has('featured_image') && !$request->hasFile('featured_image')) {
            $request->request->remove('featured_image');
        }
        if ($request->has('gallery_images') && !$request->hasFile('gallery_images')) {
            $request->request->remove('gallery_images');
        }
        
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'owner_name' => 'nullable|string|max:255',
                'category_id' => 'required|exists:nearby_business_categories,id',
                'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
                'neighborhood_id' => 'required|exists:neighborhoods,id',
                'description' => 'nullable|string',
                'address' => 'nullable|string',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'website' => 'nullable|url|max:255',
                'timing' => 'nullable|string',
                'featured_image' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:5120',
                'gallery_images.*' => 'nullable|file|image|mimes:jpeg,png,jpg,gif|max:5120',
                
                // Documents validation
                'documents' => 'nullable|array',
                'documents.*.type' => 'nullable|string',
                'documents.*.number' => 'nullable|string|max:255',
                'documents.*.expiry_date' => 'nullable|date',
                'documents.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                
                // Attachments validation (Menu/Rates/Tariff)
                'attachments' => 'nullable|array',
                'attachments.*.type' => 'nullable|string|in:menu,rates,tariff,others',
                'attachments.*.title' => 'nullable|string|max:255',
                
                // Business Hours validation
                'business_hours' => 'nullable|array',
                'business_hours.*.day_of_week' => 'nullable|integer|between:0,6',
                'business_hours.*.is_closed' => 'nullable',
                'business_hours.*.is_24_hours' => 'nullable',
                'business_hours.*.open_time' => 'nullable',
                'business_hours.*.close_time' => 'nullable',
                'business_hours.*.break_start' => 'nullable',
                'business_hours.*.break_end' => 'nullable',
            ]);
            \Log::info('Validation passed');
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation failed', ['errors' => $e->errors()]);
            throw $e;
        }

        DB::beginTransaction();
        
        try {
            \Log::info('Starting business creation');
            
            $data = $request->except(['featured_image', 'gallery_images', 'documents', 'attachments', 'business_hours']);
            
            // Set slug
            $data['slug'] = Str::slug($request->name);
            
            // Set admin-created fields - use a valid user_id or null
            $data['user_id'] = 1; // Use a default user ID or create a system user
            $data['created_by_type'] = 'admin';
            $data['status'] = 1;
            $data['rejected'] = 0;
            $data['approved_at'] = now();
            $data['approved_by'] = Auth::guard('admin')->id();
            
            \Log::info('Data prepared', ['data' => $data]);
            
            // Handle featured image
            if ($request->hasFile('featured_image')) {
                $path = $request->file('featured_image')->store('nearby/businesses/featured', 'public');
                $data['featured_image'] = $path;
                \Log::info('Featured image uploaded', ['path' => $path]);
            }
            
            \Log::info('Creating business record');
            $business = NearbyBusiness::create($data);
            \Log::info('Business created', ['id' => $business->id]);
            
            // Handle gallery images
            if ($request->hasFile('gallery_images')) {
                \Log::info('Processing gallery images');
                foreach ($request->file('gallery_images') as $index => $image) {
                    $path = $image->store('nearby/businesses/gallery', 'public');
                    
                    NearbyBusinessGalleryImage::create([
                        'business_id' => $business->id,
                        'image_path' => $path,
                        'sort_order' => $index
                    ]);
                }
                \Log::info('Gallery images uploaded');
            }
            
            // Handle documents
            if ($request->has('documents') && is_array($request->documents)) {
                foreach ($request->documents as $document) {
                    // Skip if no file or no type
                    if (!isset($document['file']) || !isset($document['type']) || empty($document['type'])) {
                        continue;
                    }
                    
                    $file = $document['file'];
                    $path = $file->store('nearby/businesses/documents', 'public');
                    
                    $documentType = NearbyDocumentType::where('slug', $document['type'])->first();
                    
                    NearbyBusinessDocument::create([
                        'business_id' => $business->id,
                        'document_name' => $file->getClientOriginalName(),
                        'document_type' => $document['type'],
                        'document_number' => $document['number'] ?? null,
                        'expiry_date' => $document['expiry_date'] ?? null,
                        'document_file' => $path,
                        'is_mandatory' => $documentType->is_mandatory ?? false,
                        'document_size' => $file->getSize(),
                        'document_mime_type' => $file->getMimeType(),
                        'uploaded_by_type' => 'admin',
                        'uploaded_by_id' => Auth::guard('admin')->id(),
                        'verified' => true,
                        'verified_at' => now(),
                        'verified_by' => Auth::guard('admin')->id()
                    ]);
                }
            }
            
            // Handle attachments (Menu/Rates/Tariff/Others)
            if ($request->has('attachments') && is_array($request->attachments)) {
                \Log::info('Processing attachments', ['count' => count($request->attachments)]);
                foreach ($request->attachments as $index => $attachment) {
                    // Skip if no files or no type
                    if (!isset($attachment['type']) || empty($attachment['type'])) {
                        continue;
                    }
                    
                    // Check if files exist in the request
                    $filesKey = "attachments.{$index}.files";
                    if ($request->hasFile($filesKey)) {
                        $files = $request->file($filesKey);
                        
                        foreach ($files as $file) {
                            $path = $file->store('nearby/businesses/attachments', 'public');
                            
                            NearbyBusinessDocument::create([
                                'business_id' => $business->id,
                                'document_name' => $attachment['title'] ?? $file->getClientOriginalName(),
                                'document_type' => strtolower($attachment['type']),
                                'document_number' => null,
                                'expiry_date' => null,
                                'document_file' => $path,
                                'is_mandatory' => false,
                                'document_size' => $file->getSize(),
                                'document_mime_type' => $file->getMimeType(),
                                'uploaded_by_type' => 'admin',
                                'uploaded_by_id' => Auth::guard('admin')->id(),
                                'verified' => true,
                                'verified_at' => now(),
                                'verified_by' => Auth::guard('admin')->id()
                            ]);
                        }
                        \Log::info('Attachments uploaded', ['type' => $attachment['type'], 'count' => count($files)]);
                    }
                }
            }
            
            // Handle business hours
            if ($request->has('business_hours') && is_array($request->business_hours)) {
                \Log::info('Processing business hours', ['count' => count($request->business_hours)]);
                foreach ($request->business_hours as $hours) {
                    // Skip if day_of_week is not set
                    if (!isset($hours['day_of_week'])) {
                        continue;
                    }
                    
                    NearbyBusinessHour::create([
                        'business_id' => $business->id,
                        'day_of_week' => $hours['day_of_week'],
                        'is_closed' => isset($hours['is_closed']) ? 1 : 0,
                        'is_24_hours' => isset($hours['is_24_hours']) ? 1 : 0,
                        'open_time' => $hours['open_time'] ?? null,
                        'close_time' => $hours['close_time'] ?? null,
                        'break_start' => $hours['break_start'] ?? null,
                        'break_end' => $hours['break_end'] ?? null,
                        'slot_duration' => $hours['slot_duration'] ?? 60,
                        'max_advance_booking_days' => $hours['max_advance_booking_days'] ?? 30,
                        'notes' => $hours['notes'] ?? null
                    ]);
                }
                \Log::info('Business hours created');
            }
            
            DB::commit();
            \Log::info('Transaction committed successfully');
            
            return redirect()->route('nearby.businesses.show', $business->id)
                ->with('success', 'Business created and approved successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Business creation failed', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create business: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $business = NearbyBusiness::with([
            'galleryImages',
            'documents',
            'businessHours'
        ])->findOrFail($id);
        
        $categories = NearbyBusinessCategory::where('status', 1)->get();
        $subcategories = NearbyBusinessSubcategory::where('category_id', $business->category_id)
            ->where('status', 1)
            ->get();
        $neighborhoods = Neighborhood::where('status', 1)->orderBy('name')->get();
        $documentTypes = NearbyDocumentType::where('status', 1)->orderBy('sort_order')->get();
        
        return view('admin.nearby.businesses.edit', compact('business', 'categories', 'subcategories', 'neighborhoods', 'documentTypes'));
    }

    public function update(Request $request, $id)
    {
        \Log::info('=== UPDATE METHOD CALLED ===', [
            'business_id' => $id,
            'has_attachments' => $request->has('attachments'),
            'all_input' => $request->except(['_token', '_method']),
            'all_files' => $request->allFiles()
        ]);
        
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('nearby_businesses')->ignore($id)
            ],
            'owner_name' => 'nullable|string|max:255',
            'category_id' => 'required|exists:nearby_business_categories,id',
            'subcategory_id' => 'nullable|exists:nearby_business_subcategories,id',
            'neighborhood_id' => 'required|exists:neighborhoods,id',
            'description' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'timing' => 'nullable|string',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'delete_gallery_images' => 'nullable|array',
            
            // Documents validation
            'documents' => 'nullable|array',
            'documents.*.id' => 'nullable|exists:nearby_business_documents,id',
            'documents.*.type' => 'nullable|string',
            'documents.*.number' => 'nullable|string|max:255',
            'documents.*.expiry_date' => 'nullable|date',
            'documents.*.file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'delete_documents' => 'nullable|array',
            
            // Attachments validation (Menu/Rates/Tariff)
            'attachments' => 'nullable|array',
            'attachments.*.type' => 'nullable|string|in:menu,rates,tariff,others',
            'attachments.*.title' => 'nullable|string|max:255',
            
            // Business Hours validation
            'business_hours' => 'nullable|array',
            'business_hours.*.id' => 'nullable|exists:nearby_business_hours,id',
            'business_hours.*.day_of_week' => 'nullable|integer|between:0,6',
            'business_hours.*.is_closed' => 'nullable',
            'business_hours.*.is_24_hours' => 'nullable',
            'business_hours.*.open_time' => 'nullable',
            'business_hours.*.close_time' => 'nullable',
            'business_hours.*.break_start' => 'nullable',
            'business_hours.*.break_end' => 'nullable',
        ]);

        DB::beginTransaction();
        
        try {
            $data = $request->except([
                'featured_image', 
                'gallery_images', 
                'delete_gallery_images',
                'documents',
                'delete_documents',
                'attachments',
                'business_hours'
            ]);
            
            $data['slug'] = Str::slug($request->name);
            $data['updated_by'] = Auth::guard('admin')->id();
            
            // Handle featured image
            if ($request->hasFile('featured_image')) {
                if ($business->featured_image) {
                    Storage::disk('public')->delete($business->featured_image);
                }
                $path = $request->file('featured_image')->store('nearby/businesses/featured', 'public');
                $data['featured_image'] = $path;
            }
            
            $business->update($data);
            
            // Handle gallery images deletion
            if ($request->filled('delete_gallery_images')) {
                foreach ($request->delete_gallery_images as $imageId) {
                    $galleryImage = NearbyBusinessGalleryImage::find($imageId);
                    if ($galleryImage && $galleryImage->business_id == $business->id) {
                        Storage::disk('public')->delete($galleryImage->image_path);
                        $galleryImage->delete();
                    }
                }
            }
            
            // Add new gallery images
            if ($request->hasFile('gallery_images')) {
                $nextSortOrder = $business->galleryImages()->max('sort_order') + 1;
                
                foreach ($request->file('gallery_images') as $index => $image) {
                    $path = $image->store('nearby/businesses/gallery', 'public');
                    
                    NearbyBusinessGalleryImage::create([
                        'business_id' => $business->id,
                        'image_path' => $path,
                        'sort_order' => $nextSortOrder + $index
                    ]);
                }
            }
            
            // Handle documents deletion
            if ($request->filled('delete_documents')) {
                foreach ($request->delete_documents as $documentId) {
                    $document = NearbyBusinessDocument::find($documentId);
                    if ($document && $document->business_id == $business->id) {
                        Storage::disk('public')->delete($document->document_file);
                        $document->delete();
                    }
                }
            }
            
            // Handle documents update/create
            if ($request->has('documents')) {
                foreach ($request->documents as $document) {
                    if (isset($document['id'])) {
                        // Update existing document
                        $existingDoc = NearbyBusinessDocument::find($document['id']);
                        if ($existingDoc && $existingDoc->business_id == $business->id) {
                            $docData = [
                                'document_number' => $document['number'] ?? $existingDoc->document_number,
                                'expiry_date' => $document['expiry_date'] ?? $existingDoc->expiry_date,
                            ];
                            
                            if (isset($document['file'])) {
                                // Delete old file
                                Storage::disk('public')->delete($existingDoc->document_file);
                                
                                $file = $document['file'];
                                $path = $file->store('nearby/businesses/documents', 'public');
                                
                                $docData['document_name'] = $file->getClientOriginalName();
                                $docData['document_file'] = $path;
                                $docData['document_size'] = $file->getSize();
                                $docData['document_mime_type'] = $file->getMimeType();
                            }
                            
                            $existingDoc->update($docData);
                        }
                    } else if (isset($document['file']) && isset($document['type']) && !empty($document['type'])) {
                        // Create new document
                        $file = $document['file'];
                        $path = $file->store('nearby/businesses/documents', 'public');
                        
                        $documentType = NearbyDocumentType::where('slug', $document['type'])->first();
                        
                        NearbyBusinessDocument::create([
                            'business_id' => $business->id,
                            'document_name' => $file->getClientOriginalName(),
                            'document_type' => $document['type'],
                            'document_number' => $document['number'] ?? null,
                            'expiry_date' => $document['expiry_date'] ?? null,
                            'document_file' => $path,
                            'is_mandatory' => $documentType->is_mandatory ?? false,
                            'document_size' => $file->getSize(),
                            'document_mime_type' => $file->getMimeType(),
                            'uploaded_by_type' => 'admin',
                            'uploaded_by_id' => Auth::guard('admin')->id(),
                            'verified' => true,
                            'verified_at' => now(),
                            'verified_by' => Auth::guard('admin')->id()
                        ]);
                    }
                }
            }
            
            // Handle attachments (Menu/Rates/Tariff/Others)
            if ($request->has('attachments') && is_array($request->attachments)) {
                \Log::info('Processing attachments in update', [
                    'count' => count($request->attachments),
                    'attachments' => $request->attachments,
                    'all_files' => $request->allFiles()
                ]);
                
                foreach ($request->attachments as $index => $attachment) {
                    \Log::info('Processing attachment index', ['index' => $index, 'attachment' => $attachment]);
                    
                    // Skip if no type
                    if (!isset($attachment['type']) || empty($attachment['type'])) {
                        \Log::info('Skipping - no type', ['index' => $index]);
                        continue;
                    }
                    
                    // Check if files exist in the request
                    $filesKey = "attachments.{$index}.files";
                    \Log::info('Checking for files', ['key' => $filesKey, 'hasFile' => $request->hasFile($filesKey)]);
                    
                    if ($request->hasFile($filesKey)) {
                        $files = $request->file($filesKey);
                        \Log::info('Files found', ['count' => count($files)]);
                        
                        foreach ($files as $file) {
                            $path = $file->store('nearby/businesses/attachments', 'public');
                            
                            NearbyBusinessDocument::create([
                                'business_id' => $business->id,
                                'document_name' => $attachment['title'] ?? $file->getClientOriginalName(),
                                'document_type' => strtolower($attachment['type']),
                                'document_number' => null,
                                'expiry_date' => null,
                                'document_file' => $path,
                                'is_mandatory' => false,
                                'document_size' => $file->getSize(),
                                'document_mime_type' => $file->getMimeType(),
                                'uploaded_by_type' => 'admin',
                                'uploaded_by_id' => Auth::guard('admin')->id(),
                                'verified' => true,
                                'verified_at' => now(),
                                'verified_by' => Auth::guard('admin')->id()
                            ]);
                        }
                        \Log::info('Attachments uploaded in update', ['type' => $attachment['type'], 'count' => count($files)]);
                    } else {
                        \Log::info('No files found for key', ['key' => $filesKey]);
                    }
                }
            } else {
                \Log::info('No attachments in request', [
                    'has_attachments' => $request->has('attachments'),
                    'is_array' => is_array($request->attachments ?? null)
                ]);
            }
            
            // Handle business hours
            if ($request->has('business_hours')) {
                foreach ($request->business_hours as $hours) {
                    if (isset($hours['id'])) {
                        // Update existing hours
                        $existingHours = NearbyBusinessHour::find($hours['id']);
                        if ($existingHours && $existingHours->business_id == $business->id) {
                            $existingHours->update([
                                'is_closed' => $hours['is_closed'] ?? false,
                                'is_24_hours' => $hours['is_24_hours'] ?? false,
                                'open_time' => $hours['open_time'] ?? null,
                                'close_time' => $hours['close_time'] ?? null,
                                'break_start' => $hours['break_start'] ?? null,
                                'break_end' => $hours['break_end'] ?? null,
                                'slot_duration' => $hours['slot_duration'] ?? 60,
                                'max_advance_booking_days' => $hours['max_advance_booking_days'] ?? 30,
                                'notes' => $hours['notes'] ?? null
                            ]);
                        }
                    } else {
                        // Create new hours
                        NearbyBusinessHour::create([
                            'business_id' => $business->id,
                            'day_of_week' => $hours['day_of_week'],
                            'is_closed' => $hours['is_closed'] ?? false,
                            'is_24_hours' => $hours['is_24_hours'] ?? false,
                            'open_time' => $hours['open_time'] ?? null,
                            'close_time' => $hours['close_time'] ?? null,
                            'break_start' => $hours['break_start'] ?? null,
                            'break_end' => $hours['break_end'] ?? null,
                            'slot_duration' => $hours['slot_duration'] ?? 60,
                            'max_advance_booking_days' => $hours['max_advance_booking_days'] ?? 30,
                            'notes' => $hours['notes'] ?? null
                        ]);
                    }
                }
            }
            
            DB::commit();
            
            return redirect()->route('nearby.businesses.show', $business->id)
                ->with('success', 'Business updated successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business update failed: ' . $e->getMessage());
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update business. Please try again.');
        }
    }

    public function destroy($id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        DB::beginTransaction();
        
        try {
            // Delete featured image
            if ($business->featured_image) {
                Storage::disk('public')->delete($business->featured_image);
            }
            
            // Delete gallery images
            foreach ($business->galleryImages as $image) {
                Storage::disk('public')->delete($image->image_path);
                $image->delete();
            }
            
            // Delete documents
            foreach ($business->documents as $doc) {
                if ($doc->document_file) {
                    Storage::disk('public')->delete($doc->document_file);
                }
                $doc->delete();
            }
            
            // Delete offer images
            foreach ($business->offers as $offer) {
                if ($offer->offer_image) {
                    Storage::disk('public')->delete($offer->offer_image);
                }
                foreach ($offer->images as $image) {
                    Storage::disk('public')->delete($image->image_path);
                    $image->delete();
                }
            }
            
            // Delete menu images
            foreach ($business->menuItems as $menu) {
                if ($menu->menu_image) {
                    Storage::disk('public')->delete($menu->menu_image);
                }
            }
            
            $business->delete();
            
            DB::commit();
            
            return redirect()->route('nearby.businesses.index')
                ->with('success', 'Business deleted successfully.');
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Business deletion failed: ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'Failed to delete business. Please try again.');
        }
    }

    public function toggleActive($id)
    {
        $business = NearbyBusiness::findOrFail($id);
        $business->active_status = !$business->active_status;
        $business->save();
        
        $status = $business->active_status ? 'activated' : 'deactivated';
        
        return redirect()->back()->with('success', "Business {$status} successfully.");
    }

    // New methods for managing additional features
    
    public function documents($id)
    {
        $business = NearbyBusiness::findOrFail($id);
        $documents = $business->documents()->with(['verifier', 'documentType'])->latest()->get();
        $documentTypes = NearbyDocumentType::where('status', 1)->orderBy('sort_order')->get();
        
        return view('admin.nearby.businesses.documents', compact('business', 'documents', 'documentTypes'));
    }

    public function uploadDocument(Request $request, $id)
    {
        $business = NearbyBusiness::findOrFail($id);
        
        $request->validate([
            'document_type' => 'required|exists:nearby_document_types,slug',
            'document_number' => 'nullable|string|max:255',
            'expiry_date' => 'nullable|date',
            'document_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        
        $file = $request->file('document_file');
        $path = $file->store('nearby/businesses/documents', 'public');
        
        $documentType = NearbyDocumentType::where('slug', $request->document_type)->first();
        
        $document = NearbyBusinessDocument::create([
            'business_id' => $business->id,
            'document_name' => $file->getClientOriginalName(),
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'expiry_date' => $request->expiry_date,
            'document_file' => $path,
            'is_mandatory' => $documentType->is_mandatory ?? false,
            'document_size' => $file->getSize(),
            'document_mime_type' => $file->getMimeType(),
            'uploaded_by_type' => 'admin',
            'uploaded_by_id' => Auth::guard('admin')->id(),
            'verified' => true,
            'verified_at' => now(),
            'verified_by' => Auth::guard('admin')->id()
        ]);
        
        return redirect()->back()->with('success', 'Document uploaded successfully.');
    }

    public function verifyDocument($id, $documentId)
    {
        $document = NearbyBusinessDocument::where('business_id', $id)->findOrFail($documentId);
        
        $document->update([
            'verified' => true,
            'verified_at' => now(),
            'verified_by' => Auth::guard('admin')->id()
        ]);
        
        return redirect()->back()->with('success', 'Document verified successfully.');
    }

    public function deleteDocument($id, $documentId)
    {
        $document = NearbyBusinessDocument::where('business_id', $id)->findOrFail($documentId);
        
        Storage::disk('public')->delete($document->document_file);
        $document->delete();
        
        return redirect()->back()->with('success', 'Document deleted successfully.');
    }

    public function menu($id)
    {
        $business = NearbyBusiness::with([
            'menuCategories' => function($q) {
                $q->with(['menuItems' => function($mq) {
                    $mq->ordered();
                }])->active()->ordered();
            }
        ])->findOrFail($id);
        
        return view('admin.nearby.businesses.menu', compact('business'));
    }

    public function rates($id)
    {
        $business = NearbyBusiness::with('rates')->findOrFail($id);
        
        return view('admin.nearby.businesses.rates', compact('business'));
    }

    public function hours($id)
    {
        $business = NearbyBusiness::with(['businessHours', 'specialHours'])->findOrFail($id);
        
        return view('admin.nearby.businesses.hours', compact('business'));
    }
	
	public function storeOffer(Request $request)
    {
        $request->validate([
            'business_id' => 'required|exists:nearby_businesses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percentage,fixed,bogo',
            'discount_value' => 'required|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'featured' => 'nullable',
            'status' => 'nullable'
        ]);

        DB::beginTransaction();
        try {
            $offer = NearbyBusinessOffer::create([
                'business_id' => $request->business_id,
                'title' => $request->title,
                'description' => $request->description,
                'discount_type' => $request->discount_type,
                'discount_value' => $request->discount_value,
                'valid_from' => $request->valid_from,
                'valid_to' => $request->valid_to,
                'featured' => $request->has('featured') ? 1 : 0,
                'status' => $request->has('status') ? 1 : 0,
                'priority' => 0
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('nearby/offers', 'public');
                    NearbyOfferImage::create([
                        'offer_id' => $offer->id,
                        'image_path' => $path,
                        'is_primary' => $index === 0,
                        'sort_order' => $index
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('nearby.businesses.show', $request->business_id)
                ->with('success', 'Offer created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Offer creation failed: ' . $e->getMessage());
            return redirect()->back()->withInput()
                ->with('error', 'Failed to create offer: ' . $e->getMessage());
        }
    }

    public function bulkDelete(Request $request)
    {
        Log::info('Bulk delete started', ['business_ids' => $request->business_ids]);
        
        $request->validate([
            'business_ids' => 'required|array',
            'business_ids.*' => 'exists:nearby_businesses,id'
        ]);

        DB::beginTransaction();
        
        try {
            $businesses = NearbyBusiness::whereIn('id', $request->business_ids)->get();
            $deletedCount = 0;
            
            foreach ($businesses as $business) {
                try {
                    // Delete featured image
                    if ($business->featured_image && Storage::disk('public')->exists($business->featured_image)) {
                        Storage::disk('public')->delete($business->featured_image);
                    }
                    
                    // Delete gallery images
                    if ($business->galleryImages) {
                        foreach ($business->galleryImages as $image) {
                            if ($image->image_path && Storage::disk('public')->exists($image->image_path)) {
                                Storage::disk('public')->delete($image->image_path);
                            }
                            $image->delete();
                        }
                    }
                    
                    // Delete documents
                    if ($business->documents) {
                        foreach ($business->documents as $doc) {
                            if ($doc->document_file && Storage::disk('public')->exists($doc->document_file)) {
                                Storage::disk('public')->delete($doc->document_file);
                            }
                            $doc->delete();
                        }
                    }
                    
                    // Delete offers and their images
                    if ($business->offers) {
                        foreach ($business->offers as $offer) {
                            if (isset($offer->offer_image) && Storage::disk('public')->exists($offer->offer_image)) {
                                Storage::disk('public')->delete($offer->offer_image);
                            }
                            if (method_exists($offer, 'images') && $offer->images) {
                                foreach ($offer->images as $image) {
                                    if ($image->image_path && Storage::disk('public')->exists($image->image_path)) {
                                        Storage::disk('public')->delete($image->image_path);
                                    }
                                    $image->delete();
                                }
                            }
                            $offer->delete();
                        }
                    }
                    
                    // Delete business hours
                    if ($business->businessHours) {
                        $business->businessHours()->delete();
                    }
                    
                    // Delete the business
                    $business->delete();
                    $deletedCount++;
                    
                } catch (\Exception $e) {
                    Log::error('Failed to delete business', [
                        'business_id' => $business->id,
                        'error' => $e->getMessage()
                    ]);
                    // Continue with next business
                }
            }
            
            DB::commit();
            
            Log::info('Bulk delete completed', ['deleted_count' => $deletedCount]);
            
            return response()->json([
                'success' => true,
                'message' => $deletedCount . ' business(es) deleted successfully.'
            ]);
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk deletion failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete businesses: ' . $e->getMessage()
            ], 500);
        }
    }
}