@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-3">
    <div class="flex items-center justify-between p-5 border-b border-gray-200 bg-gray-100">
        <h2 class="font-bold text-2xl text-gray-800">
            {{ isset($faq) ? '✏️ Edit FAQ' : '➕ Add New FAQ' }}
        </h2>
    </div>

    <form method="POST" action="{{ route('admin.faq.save') }}">
        @csrf
        @if (isset($faq))
            <input type="hidden" name="id" value="{{ $faq->id }}">
        @endif

        <div class="p-5 space-y-5 text-sm">
            {{-- Display General Errors --}}
            @if($errors->any())
			<div class="p-3 text-red-600 text-sm">
				<ul class="list-disc list-inside">
					@foreach($errors->all() as $error)
						<li style="color: red;">{{ $error }}</li>
					@endforeach
				</ul>
			</div>
			@endif


            {{-- Question --}}
            <div>
                <label class="block font-semibold mb-1 text-gray-700">Question <span class="text-red-600">*</span></label>
                <input type="text" name="question" value="{{ old('question', $faq->question ?? '') }}"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('question') border-red-500 @enderror"
                    required>
                @error('question')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Answer --}}
            <div>
                <label class="block font-semibold mb-1 text-gray-700">Answer <span class="text-red-600">*</span></label>
                <textarea name="answer" rows="5"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('answer') border-red-500 @enderror"
                    required>{{ old('answer', $faq->answer ?? '') }}</textarea>
                @error('answer')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Sort Order --}}
            <div>
                <label class="block font-semibold mb-1 text-gray-700">Sort Order <span class="text-red-600">*</span></label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $faq->sort_order ?? 1) }}"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('sort_order') border-red-500 @enderror"
                    required min="1">
                @error('sort_order')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Status --}}
            <div>
                <label class="block font-semibold mb-1 text-gray-700">Status <span class="text-red-600">*</span></label>
                <select name="status"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('status') border-red-500 @enderror"
                    required>
                    <option value="1" {{ old('status', $faq->status ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ old('status', $faq->status ?? 1) == 0 ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Buttons --}}
        <div class="flex justify-between p-5 border-t border-gray-200 mt-5">
            <a href="{{ route('admin.faq.index') }}"
                class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-4 mr-3 rounded">
                ← Back
            </a>
            <button type="submit" class="btn btn-sm btn-primary">
                {{ isset($faq) ? 'Update FAQ' : 'Create FAQ' }}
            </button>
        </div>
    </form>
</div>
@endsection