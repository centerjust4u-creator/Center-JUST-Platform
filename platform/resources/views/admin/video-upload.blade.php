@php
    $settings = [
        'startUrl' => route('video-uploads.start', $getRecord()),
        'pieceUrl' => route('video-uploads.piece', 'VIDEO'),
        'token' => csrf_token(),
        'maxBytes' => \App\Models\VideoAsset::MAX_BYTES,
        'messages' => [
            'type' => __('Please choose an MP4 video. If yours is another kind, save or export it as MP4 first.'),
            'size' => __('This video is larger than 3 GB. Export it in 720p, which is clear enough for a lecture and much smaller.'),
            'space' => __('There is not enough space left on the server. Delete videos you no longer use, under "Videos and space".'),
            'signin' => __('You are no longer signed in, or may not change this lecture. Sign in again, choose the same file, and the upload continues.'),
            'failed' => __('The upload stopped. Choose the same file again and it continues where it stopped.'),
        ],
    ];
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
  <div class="cj-upload" x-data="videoUpload({ ...@js($settings), state: $wire.$entangle('{{ $getStatePath() }}') })">
    <label class="cj-upload-button" x-bind:class="busy && 'busy'">
      <input type="file" accept="video/mp4,video/webm,.mp4,.webm" x-on:change="choose($event)" x-bind:disabled="busy">
      <span x-text="busy || state ? name : @js(__('Choose a video from this computer'))"></span>
    </label>
    <p>{{ __('MP4, up to 3 GB. A one-hour lecture in 720p is usually 0.5 to 1 GB.') }}</p>
    <div x-show="busy" x-cloak role="status">
      <progress max="100" x-bind:value="percent"></progress>
      <p><strong x-text="percent + '%'"></strong> <span x-text="waiting ? @js(__('Waiting for the internet connection. The upload continues by itself.')) : @js(__('Uploading. Keep this page open.'))"></span></p>
    </div>
    <p class="cj-good" x-show="state && ! busy" x-cloak role="status">{{ __('Uploaded. Now press "Use this video".') }}</p>
    <p class="cj-bad" x-show="problem" x-cloak x-text="problem" role="alert"></p>
  </div>
</x-dynamic-component>
