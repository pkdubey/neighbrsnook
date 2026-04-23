@extends('admin.layout.appblog')

@section('content')
<div class="intro-y box mt-5 p-6 m-4" style="padding: 20px;">
    <h2 class="text-xl font-bold mb-4">➕ Create Blog</h2>

    <form action="{{ route('blog.panel.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="grid grid-cols-12 gap-4">

            <!-- Title -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Title</label>
                <input type="text" id="title" name="title" class="form-control mt-2" placeholder="Enter blog title" required>
            </div>

            <!-- Slug -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Slug</label>
                <input type="text" id="slug" name="slug" class="form-control mt-2" placeholder="auto or manual slug">
            </div>


            <!-- Categories -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-medium">Categories (Press Ctrl and select mulitple Categories)</label>

                <!-- Multi Select -->
                <select id="categorySelect" name="categories[]" multiple
                    class="form-select w-full mt-2">
                    @foreach ($cats as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <label class="font-medium mt-4">Slected Categories</label>
                <!-- Selected Tags Rendering -->
                <div id="selectedCategories"
                    class="flex flex-wrap gap-2 mt-3"
                    style="border:1px solid #000; padding:28px; border-radius:6px; background: black;">
                </div>

            </div>


            <!-- Author -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Author</label>
                <select name="author_id" class="form-select mt-2" required>
                    <option value="">Select Author</option>
                    @foreach($authors as $author)
                    <option value="{{ $author->id }}">{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>


            <!-- Status -->
            <div class="col-span-12 lg:col-span-6">
                <label class="font-semibold">Status</label>
                <select name="status" class="form-select mt-2" required>
                    <option value="0">Draft</option>
                    <option value="1">Published</option>
                </select>
            </div>

    

            <!-- Description (Editor) -->
            <!-- <div class="col-span-12">
                <label class="font-semibold">Full Description</label>
                <div class="col-span-12 lg:col-span-6">
                    <div class="box">
                        <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200 dark:border-dark-5">
                 
                        </div>
                        <div class="p-5" id="standard-editor">
                            <div class="preview" style="display: block; opacity: 1;">
                                <div class="editor" contenteditable="true" style="min-height: 200px; border:1px solid #ddd; padding:10px;">
                                    <p>Content</p>
                                </div>
                            </div>
                        </div>
                    </div>
                 
                    <textarea id="content" name="content" style="display:none;"></textarea>
                </div>
            </div> -->

            <!-- Description (Editor) -->
            <div class="col-span-12">
                <label class="font-semibold">Full Description</label>
                <div class="col-span-12 lg:col-span-12">
                    <textarea name="content" id="content" rows="10" class="form-control mt-2" placeholder="Enter full content here..."></textarea>
                </div>
            </div>
            <!-- Image -->
            <div class="col-span-12">
                <label class="font-semibold">Featured Image</label>
                <input type="file" name="image" class="form-control mt-2">
            </div>



        </div>


        <!-- ====================== SEO SECTION ====================== -->
        <div class="intro-y box p-5 mt-5">

            <h2 class="text-lg font-bold mb-4">SEO Settings</h2>

            <div class="grid grid-cols-12 gap-4">

                <!-- seo_title -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Title</label>
                    <input type="text" name="seo_title" class="form-control w-full mt-2" placeholder="Enter SEO Title">
                </div>

                <!-- seo_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Description</label>
                    <textarea name="seo_description" class="form-control w-full mt-2" placeholder="Enter SEO Description"></textarea>
                </div>

                <!-- seo_keywords -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">SEO Keywords</label>
                    <input type="text" name="seo_keywords" class="form-control w-full mt-2" placeholder="keyword1, keyword2, keyword3">
                </div>

                <!-- meta_keywords -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">Meta Keywords</label>
                    <input type="text" name="meta_keywords" class="form-control w-full mt-2" placeholder="Meta keywords">
                </div>

                <!-- meta_description -->
                <div class="col-span-12 lg:col-span-12">
                    <label class="font-semibold">Meta Description</label>
                    <textarea name="meta_description" class="form-control w-full mt-2" placeholder="Meta description here..."></textarea>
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
                    <input type="text" name="og_title" class="form-control w-full mt-2" placeholder="OG Title">
                </div>

                <!-- og_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">OG Description</label>
                    <textarea name="og_description" class="form-control w-full mt-2" placeholder="OG Description"></textarea>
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
                    <input type="text" name="twitter_title" class="form-control w-full mt-2" placeholder="Twitter Title">
                </div>

                <!-- twitter_description -->
                <div class="col-span-12 lg:col-span-6">
                    <label class="font-semibold">Twitter Description</label>
                    <textarea name="twitter_description" class="form-control w-full mt-2" placeholder="Twitter Description"></textarea>
                </div>

            </div>

        </div>

        <!-- Submit -->
        <div class="mt-6">
            <button class="btn btn-primary">Create Blog</button>
        </div>
    </form>
</div>

<!-- jQuery Script -->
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

            // remove tag on click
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

        select.addEventListener("change", renderSelected);
    });
</script>

<!-- CKEditor Script -->

<script src="https://cdn.ckeditor.com/4.21.0/standard/ckeditor.js"></script>
<script>
    // Replace the textarea with CKEditor
    CKEDITOR.replace('content', {
        height: 300,
        removeButtons: '', // customize if needed
    });
</script>


<script>
    $(document).ready(function() {
        $('#title').on('input', function() {
            var text = $(this).val();

            // Convert to slug
            var slug = text.toLowerCase() // Lowercase
                .trim() // Remove spaces at start/end
                .replace(/[\s\W-]+/g, '-') // Replace spaces/non-word chars with -
                .replace(/^-+|-+$/g, ''); // Remove leading/trailing -

            $('#slug').val(slug);
        });
    });
</script>


@endsection