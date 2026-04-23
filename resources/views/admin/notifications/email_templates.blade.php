@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-4 m-4">
    <h2 class="text-xl font-bold mt-6 mb-6">📧 Email Notification Templates</h2>

    <div class="grid grid-cols-12 gap-6">
        @foreach($emails as $module => $items)
        <div class="col-span-12 md:col-span-6">
            <div id="category-{{ $module }}" class="intro-y box">
                <!-- Module Header -->
                <div class="flex items-center p-5 border-b border-gray-200 bg-gray-50">
                    <h2 class="font-medium text-lg">
                        {{ ucfirst($module) }} Emails
                    </h2>
                </div>

                <!-- Templates Accordion -->
                <div class="p-5">
                    <div id="accordion-{{ $module }}" class="accordion">
                        @foreach($items as $index => $template)
                        <div class="accordion-item">
                            <div id="accordion-header-{{ $module }}-{{ $index }}" class="accordion-header">
                                <button class="accordion-button collapsed" type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#accordion-body-{{ $module }}-{{ $index }}" 
                                    aria-expanded="false" 
                                    aria-controls="accordion-body-{{ $module }}-{{ $index }}">
                                    {{ $template->subject }}
                                </button>
                            </div>
                            <div id="accordion-body-{{ $module }}-{{ $index }}" 
                                class="accordion-collapse collapse" 
                                aria-labelledby="accordion-header-{{ $module }}-{{ $index }}" 
                                data-bs-parent="#accordion-{{ $module }}">
                                <div class="accordion-body text-gray-700 leading-relaxed">
                                    <form action="{{ route('email.update') }}" method="post">
                                        @csrf
                                        <input type="hidden" name="emailId" value="{{ $template->id }}">

                                        <div class="mt-3">
                                            <label class="form-label">Subject</label>
                                            <input type="text" name="subjectN" class="form-control" 
                                                value="{{ $template->subject }}">
                                        </div>

                                        <div class="mt-3">
                                            <label class="form-label">Message</label>
                                            <textarea name="messageN" rows="4" class="form-control">{{ $template->message }}</textarea>
                                        </div>

                                        <div class="flex justify-between items-center mt-4 text-sm text-gray-500">
                                            <span>Updated by: {{ $template->update_by ?? 'N/A' }}</span>
                                            <span>{{ $template->updated_at ?? '' }}</span>
                                        </div>

                                        <div class="flex justify-end mt-4">
                                            <button class="btn btn-primary w-24">Update</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
