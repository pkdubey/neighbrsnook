@extends('admin.layout.app')

@section('content')
<div class="intro-y box mt-5 p-4 m-4">
    <h2 class="text-xl font-bold mt-6 mb-6">📌 Notification Templates</h2>

    <!-- Grid with 50/50 split -->
    <div class="grid grid-cols-12 gap-6">
        @foreach($templates as $type => $items)
        <div class="col-span-12 md:col-span-6">
            <div id="category-{{ $type }}" class="intro-y box">
                <!-- Category Header -->
                <div class="flex items-center p-5 border-b border-gray-200 bg-gray-50">
                    <h2 class="font-medium text-lg">
                        {{ ucfirst($type) }} Notifications
                    </h2>
                </div>

                <!-- Templates Accordion -->
                <div class="p-5">
                    <div id="faq-accordion-{{ $type }}" class="accordion">
                        @foreach($items as $index => $template)
                        <div class="accordion-item">
                            <div id="faq-accordion-content-{{ $type }}-{{ $index }}" class="accordion-header">
                                <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }}" type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#faq-accordion-collapse-{{ $type }}-{{ $index }}"
                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                    aria-controls="faq-accordion-collapse-{{ $type }}-{{ $index }}">
                                    {{ $template->title }}
                                </button>
                            </div>
                            <div id="faq-accordion-collapse-{{ $type }}-{{ $index }}"
                                class="accordion-collapse collapse"
                                aria-labelledby="faq-accordion-content-{{ $type }}-{{ $index }}"
                                data-bs-parent="#faq-accordion-{{ $type }}">
                                <div class="accordion-body text-gray-700 dark:text-gray-600 leading-relaxed">
                                    <form action="{{ route('updatetemplatesView') }}" method="post" >
                                        @csrf
                                        <input type="hidden" name="notId" value="{{ $template->id }}">

                                        <div class="mt-3">
                                            <label class="form-label">Subject</label>
                                            <input type="text" name="subjectN" class="form-control"
                                                value="{{ $template->title }}">
                                        </div>

                                        <div class="mt-3">
                                            <label class="form-label">Message</label>
                                            <input type="text" name="messageN" class="form-control"
                                                value="{{ $template->message }}">
                                        </div>

                                        <div class="flex justify-end mt-4">
                                            <button class="btn btn-primary w-20 mr-auto">Update</button>
                                            <span style="float: right;" class="text-xs text-gray-500">
                                                Updated by : {{ $template->updated_by ?? 'N/A' }} <br>
                                                {{ $template->updated_at ?? '' }}
                                            </span>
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