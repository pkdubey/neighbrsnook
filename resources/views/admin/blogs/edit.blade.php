@extends('admin.layout.appblog')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <h2 class="text-xl font-bold mb-4">✏️ Edit Blog</h2>

    <form action="{{ route('blog.panel.update', ['blog_panel' => $blog->id]) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-12 gap-4">

            <!-- Title -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Title</label>
                <input type="text" id="title" name="title" class="form-control mt-2"
                    value="{{ old('title', $blog->title) }}" required>
            </div>

            <!-- Slug -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Slug</label>
                <input type="text" id="slug" name="slug" class="form-control mt-2"
                    value="{{ old('slug', $blog->slug) }}">
            </div>

            <!-- Categories -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-medium">Categories (Press Ctrl and select multiple)</label>
                <select id="categorySelect" name="categories[]" multiple class="form-select w-full mt-2">
                    @foreach ($cats as $cat)
                    <option value="{{ $cat->id }}"
                        {{ in_array($cat->id, $blog->categories->pluck('id')->toArray()) ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                    @endforeach
                </select>

                <label class="font-medium mt-4">Selected Categories</label>
                <div id="selectedCategories" class="flex flex-wrap gap-2 mt-3"
                    style="border:1px solid #000; padding:28px; border-radius:6px; background: black;">
                </div>
            </div>

            <!-- Author -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Author</label>
                <select name="author_id" class="form-select mt-2" required>
                    <option value="">Select Author</option>
                    @foreach($authors as $author)
                    <option value="{{ $author->id }}"
                        {{ $author->id == old('author_id', $blog->author_id) ? 'selected' : '' }}>
                        {{ $author->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Status</label>
                <select name="status" class="form-select mt-2" required>
                    <option value="0" {{ $blog->status == 0 ? 'selected' : '' }}>Draft</option>
                    <option value="1" {{ $blog->status == 1 ? 'selected' : '' }}>Published</option>
                </select>
            </div>

   

            <!-- Full Content -->
            <div class="col-span-12">
                <label class="font-semibold">Full Content</label>
                <textarea name="content" id="content" rows="10" class="form-control mt-2"
                    placeholder="Enter full content here...">{{ old('content', $blog->content) }}</textarea>
            </div>

            <!-- Featured Images -->
            <div class="col-span-12">
                <label class="font-semibold">Featured Images</label>
                <input type="file" name="image[]" class="form-control mt-2" multiple>

                @if($blog->images->count() > 0)
                <div class="mt-3 flex gap-2 flex-wrap">
                    @foreach($blog->images as $img)
                    <img src="{{ asset('storage/blog/'.$img->image_url) }}" width="100" class="rounded">
                    @endforeach
                </div>
                @endif
            </div>

        </div>

        <!-- ====================== SEO SECTION ====================== -->
        <div class="intro-y box p-5 mt-5">

            <h2 class="text-lg font-bold mb-4">SEO Settings</h2>

            <div class="grid grid-cols-12 gap-4">

                <!-- seo_title -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Title</label>
                    <input type="text" name="seo_title" class="form-control w-full mt-2" placeholder="Enter SEO Title"
                        value="{{ old('seo_title', $blog->meta->seo_title ?? '') }}">
                </div>

                <!-- seo_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Description</label>
                    <textarea name="seo_description" class="form-control w-full mt-2" placeholder="Enter SEO Description">{{ old('seo_description', $blog->meta->seo_description ?? '') }}</textarea>
                </div>

                <!-- seo_keywords -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Keywords</label>
                    <input type="text" name="seo_keywords" class="form-control w-full mt-2" placeholder="keyword1, keyword2, keyword3"
                        value="{{ old('seo_keywords', $blog->meta->seo_keywords ?? '') }}">
                </div>

                <!-- meta_keywords -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">Meta Keywords</label>
                    <input type="text" name="meta_keywords" class="form-control w-full mt-2" placeholder="Meta keywords"
                        value="{{ old('meta_keywords', $blog->meta->meta_keywords ?? '') }}">
                </div>

                <!-- meta_description -->
                <div class="col-span-12 lg:col-span-12">
                    <label class="font-semibold">Meta Description</label>
                    <textarea name="meta_description" class="form-control w-full mt-2" placeholder="Meta description here...">{{ old('meta_description', $blog->meta->meta_description ?? '') }}</textarea>
                </div>

            </div>

        </div>

        <!-- ====================== OG (Open Graph) SECTION ====================== -->
        <div class="intro-y box p-5 mt-5">

            <h2 class="text-lg font-bold mb-4">OG (Open Graph) Settings</h2>

            <div class="grid grid-cols-12 gap-4">

                <!-- og_title -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">OG Title</label>
                    <input type="text" name="og_title" class="form-control w-full mt-2" placeholder="OG Title"
                        value="{{ old('og_title', $blog->meta->og_title ?? '') }}">
                </div>

                <!-- og_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">OG Description</label>
                    <textarea name="og_description" class="form-control w-full mt-2" placeholder="OG Description">{{ old('og_description', $blog->meta->og_description ?? '') }}</textarea>
                </div>

            </div>

        </div>

        <!-- ====================== TWITTER SECTION ====================== -->
        <div class="intro-y box p-5 mt-5">

            <h2 class="text-lg font-bold mb-4">Twitter SEO Settings</h2>

            <div class="grid grid-cols-12 gap-4">

                <!-- twitter_title -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">Twitter Title</label>
                    <input type="text" name="twitter_title" class="form-control w-full mt-2" placeholder="Twitter Title"
                        value="{{ old('twitter_title', $blog->meta->twitter_title ?? '') }}">
                </div>

                <!-- twitter_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">Twitter Description</label>
                    <textarea name="twitter_description" class="form-control w-full mt-2" placeholder="Twitter Description">{{ old('twitter_description', $blog->meta->twitter_description ?? '') }}</textarea>
                </div>

            </div>

        </div>


        <!-- Submit -->
        <div class="mt-6">
            <button class="btn btn-primary">Update Blog</button>
        </div>
    </form>
</div>

<!-- JS for Categories Multi-select -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const select = document.getElementById("categorySelect");
        const output = document.getElementById("selectedCategories");

        function renderSelected() {
            output.innerHTML = "";
            Array.from(select.selectedOptions).forEach(opt => {
                let tag = document.createElement("div");
                tag.className = "px-3 py-1 bg-blue-600 text-white rounded-full text-sm flex items-center gap-2";
                tag.innerHTML = `
                ${opt.text} 
                <button type="button" class="text-white font-bold removeTag" data-value="${opt.value}">×</button>
            `;
                output.appendChild(tag);
            });

            document.querySelectorAll(".removeTag").forEach(btn => {
                btn.addEventListener("click", function() {
                    const value = this.getAttribute("data-value");
                    Array.from(select.options).forEach(o => {
                        if (o.value === value) o.selected = false;
                    });
                    renderSelected();
                });
            });
        }

        renderSelected();
        select.addEventListener("change", renderSelected);
    });
</script>

<!-- CKEditor -->
<script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
<script>
    CKEDITOR.replace('content', {
        height: 300
    });
</script>

<!-- Auto-generate Slug -->
<script>
    $(document).ready(function() {
        $('#title').on('input', function() {
            var text = $(this).val();
            var slug = text.toLowerCase().trim().replace(/[\s\W-]+/g, '-').replace(/^-+|-+$/g, '');
            $('#slug').val(slug);
        });
    });
</script>

@endsection