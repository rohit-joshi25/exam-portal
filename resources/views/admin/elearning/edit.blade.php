@extends('layouts.admin')
@section('title','Edit E-Learning')

@section('content')

<div class="max-w-5xl mx-auto">

    <form action="{{ route('admin.elearning.update', $content->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="mb-6 grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-orange-100 bg-orange-50 p-4">
                <p class="text-sm font-semibold text-gray-800">PDF notes</p>
                @if($content->pdf_file)
                    <p class="mt-1 text-xs text-gray-600">A PDF is already attached. Upload a new file to replace it.</p>
                    @if(public_storage_url($content->pdf_file))
                        <a href="{{ public_storage_url($content->pdf_file) }}" target="_blank" class="mt-2 inline-flex text-sm font-medium text-orange-700 hover:underline">View current PDF</a>
                    @endif
                @else
                    <p class="mt-1 text-xs text-gray-600">No PDF attached yet.</p>
                @endif
                <input type="file" name="pdf_file" accept=".pdf" class="mt-3 w-full rounded-lg border border-gray-300 bg-white p-2.5">
            </div>
            <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4">
                <p class="text-sm font-semibold text-gray-800">Uploaded video</p>
                @if($content->video_file)
                    <p class="mt-1 text-xs text-gray-600">A video file is already attached. Upload a new file to replace it.</p>
                    @if(public_storage_url($content->video_file))
                        <a href="{{ public_storage_url($content->video_file) }}" target="_blank" class="mt-2 inline-flex text-sm font-medium text-indigo-700 hover:underline">Watch current video</a>
                    @endif
                @else
                    <p class="mt-1 text-xs text-gray-600">No uploaded video yet (YouTube link can still be used).</p>
                @endif
                <input type="file" name="video_file" accept="video/mp4,video/quicktime,video/x-msvideo" class="mt-3 w-full rounded-lg border border-gray-300 bg-white p-2.5">
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Class -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Class
                    </label>

                    <input type="text"
                        name="class_id"
                        value="{{ $content->class_id }}"
                        class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Topic -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Topic
                    </label>

                    <input type="text"
                        name="topic"
                        value="{{ $content->topic }}"
                        class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Sub Topic -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Sub Topic
                    </label>

                    <input type="text"
                        name="sub_topic"
                        value="{{ $content->sub_topic }}"
                        class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Video Link -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Video Link
                    </label>

                    <input type="text"
                        name="video_link"
                        value="{{ $content->video_link }}"
                        class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-indigo-500">
                </div>

            </div>

            <!-- Lesson Content Editor -->
            <div class="mt-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Lesson Content
                </label>

                <textarea id="editor" name="content" rows="12"
                    class="w-full min-h-[300px] border border-gray-300 rounded-lg p-3 bg-white">{!! old('content', $content->content ?? '') !!}</textarea>
            </div>

            @php $youtubeEmbed = youtube_embed_url($content->video_link); @endphp
            @if($youtubeEmbed)
            <div class="mt-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">YouTube preview</label>
                <div class="aspect-video overflow-hidden rounded-lg bg-black">
                    <iframe class="h-full w-full" src="{{ $youtubeEmbed }}" title="YouTube preview" allowfullscreen loading="lazy"></iframe>
                </div>
            </div>
            @elseif($content->video_link)
            <div class="mt-6">
                <a href="{{ Str::startsWith($content->video_link, ['http://','https://']) ? $content->video_link : 'https://'.$content->video_link }}"
                    target="_blank" class="text-indigo-600 font-medium hover:underline">
                    Open video link
                </a>
            </div>
            @endif

        </div>

        <!-- Buttons -->
        <div class="flex justify-between items-center mt-6">

            <a href="{{ route('admin.elearning.index', ['class' => $content->class_id]) }}"
                class="px-5 py-2.5 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100">
                ← Back
            </a>

            <button
                class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg shadow">
                Update Lesson
            </button>

        </div>

    </form>

</div>

@include('admin.elearning.partials.lesson-editor')

@endsection