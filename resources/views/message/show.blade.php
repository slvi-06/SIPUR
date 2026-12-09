@extends('layouts.app')

@section('title', $message->subject . ' - SIPUR')

@section('content')

<style>

.message-detail-page {
    padding: 28px 30px;
}

.message-detail-card {
    max-width: 850px;
    margin: auto;
    border: 0;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,.06);
    overflow: hidden;
}

.message-detail-header {
    padding: 20px;
    border-bottom: 1px solid #edf0f2;
}

.message-detail-subject {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
}

.message-detail-meta {
    margin-top: 7px;
    color: #9aa0a6;
    font-size: 11px;
}

.message-detail-body {
    padding: 25px;
}

.message-bubble {
    padding: 17px;
    border-radius: 10px;
    background: #f8f9fa;
    color: #495057;
    font-size: 13px;
    line-height: 1.7;
    white-space: pre-line;
}

.message-thread {
    padding: 20px 25px;
    border-top: 1px solid #edf0f2;
}

.message-thread-item {
    margin-bottom: 15px;
}

.message-thread-item:last-child {
    margin-bottom: 0;
}

.message-thread-name {
    margin-bottom: 5px;
    font-size: 11px;
    font-weight: 700;
}

.message-thread-bubble {
    padding: 12px 15px;
    border-radius: 9px;
    background: #eef6ff;
    color: #495057;
    font-size: 12px;
    line-height: 1.6;
    white-space: pre-line;
}

.message-reply {
    padding: 20px 25px;
    border-top: 1px solid #edf0f2;
}

.message-reply textarea {
    min-height: 110px;
    resize: vertical;
    border-radius: 8px;
    font-size: 12px;
}

</style>


<div class="message-detail-page">

    <div class="message-detail-card card">

        {{-- HEADER --}}
        <div class="message-detail-header">

            <h4 class="message-detail-subject">

                {{ $message->subject }}

            </h4>


            <div class="message-detail-meta">

                <i class="fa fa-user me-1"></i>

                {{ $message->sender->name ?? 'Pengguna' }}

                →

                {{ $message->recipient->name ?? 'Pengguna' }}

                ·

                {{ $message->created_at?->format('d M Y H:i') }}

            </div>

        </div>


        {{-- MAIN MESSAGE --}}
        <div class="message-detail-body">

            <div class="message-bubble">

                {{ $message->message }}

            </div>


            @if($message->related_id)

                <div class="mt-3 p-3 rounded bg-light">

                    <div
                        class="text-muted"
                        style="font-size:10px;"
                    >

                        TERKAIT SPJ

                    </div>

                    <strong style="font-size:12px;">

                        SPJ #{{ $message->related_id }}

                    </strong>

                </div>

            @endif

        </div>


        {{-- REPLIES --}}
        @if($message->replies->count())

            <div class="message-thread">

                @foreach($message->replies as $reply)

                    <div class="message-thread-item">

                        <div class="message-thread-name">

                            {{ $reply->sender->name ?? 'Pengguna' }}

                            <span
                                class="text-muted fw-normal ms-1"
                            >

                                {{ $reply->created_at?->diffForHumans() }}

                            </span>

                        </div>


                        <div class="message-thread-bubble">

                            {{ $reply->message }}

                        </div>

                    </div>

                @endforeach

            </div>

        @endif


        {{-- REPLY --}}
        <div class="message-reply">

            <form
                action="{{ route('messages.reply', $message->id) }}"
                method="POST"
            >

                @csrf


                <label
                    class="form-label"
                    style="font-size:12px;font-weight:600;"
                >

                    Balas Pesan

                </label>


                <textarea
                    name="message"
                    class="form-control @error('message') is-invalid @enderror"
                    placeholder="Tulis balasan..."
                    required
                >{{ old('message') }}</textarea>


                @error('message')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror


                <div class="d-flex justify-content-between mt-3">

                    <a
                        href="{{ route('messages.index') }}"
                        class="btn btn-light btn-sm"
                    >

                        <i class="fa fa-arrow-left me-1"></i>

                        Kembali

                    </a>


                    <button
                        type="submit"
                        class="btn btn-primary btn-sm"
                    >

                        <i class="fa fa-paper-plane me-1"></i>

                        Kirim Balasan

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection