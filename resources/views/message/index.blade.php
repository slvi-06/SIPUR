@extends('layouts.app')

@section('title', 'Pesan - SIPUR')

@section('content')

<style>

.message-page {
    padding: 28px 30px;
}

.message-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 20px;
}

.message-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.message-title-icon {
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #eef6ff;
    color: #0d6efd;
    font-size: 20px;
}

.message-title h4 {
    margin: 0;
    font-weight: 700;
}

.message-title p {
    margin: 3px 0 0;
    color: #9aa0a6;
    font-size: 12px;
}

.message-card {
    border: 0;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 4px 18px rgba(0,0,0,.06);
    overflow: hidden;
}

.message-tabs {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 15px 18px;
    border-bottom: 1px solid #edf0f2;
}

.message-tab {
    padding: 8px 14px;
    border-radius: 7px;
    color: #6c757d;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}

.message-tab:hover {
    background: #f5f8fc;
    color: #0d6efd;
}

.message-tab.active {
    background: #eef6ff;
    color: #0d6efd;
}

.message-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 15px 18px;
    border-bottom: 1px solid #edf0f2;
}

.message-search {
    max-width: 300px;
}

.message-search input {
    border-radius: 7px;
    font-size: 12px;
}

.message-list {
    min-height: 350px;
}

.message-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 15px 18px;
    border-bottom: 1px solid #f0f2f4;
    color: inherit;
    text-decoration: none;
    transition: .2s ease;
}

.message-row:hover {
    background: #f8fafc;
}

.message-row.unread {
    background: #f1f7ff;
}

.message-avatar {
    width: 42px;
    height: 42px;
    min-width: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #eef6ff;
    color: #0d6efd;
    font-size: 15px;
    font-weight: 700;
}

.message-row-content {
    flex: 1;
    min-width: 0;
}

.message-row-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.message-person {
    color: #212529;
    font-size: 13px;
    font-weight: 700;
}

.message-subject {
    margin-top: 2px;
    color: #495057;
    font-size: 12px;
    font-weight: 600;
}

.message-preview {
    margin-top: 3px;
    overflow: hidden;
    color: #9aa0a6;
    font-size: 11px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.message-time {
    color: #adb5bd;
    font-size: 10px;
    white-space: nowrap;
}

.message-unread-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #0d6efd;
}

.message-empty {
    padding: 70px 20px;
    text-align: center;
}

.message-empty-icon {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 14px;
    border-radius: 50%;
    background: #eef6ff;
    color: #0d6efd;
    font-size: 25px;
}

.message-empty h5 {
    font-size: 15px;
    font-weight: 700;
}

.message-empty p {
    margin: 0;
    color: #adb5bd;
    font-size: 11px;
}

@media (max-width: 768px) {

    .message-page {
        padding: 20px 15px;
    }

    .message-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .message-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .message-search {
        max-width: none;
    }

}

</style>


<div class="message-page">

    {{-- HEADER --}}
    <div class="message-header">

        <div class="message-title">

            <div class="message-title-icon">
                <i class="fa fa-envelope"></i>
            </div>

            <div>

                <h4>Pesan</h4>

                <p>
                    Komunikasi antar pengguna SIPUR
                </p>

            </div>

        </div>


        <a
            href="{{ route('messages.create') }}"
            class="btn btn-primary btn-sm"
        >

            <i class="fa fa-pen me-1"></i>

            Tulis Pesan

        </a>

    </div>


    <div class="message-card">

        {{-- TABS --}}
        <div class="message-tabs">

            <a
                href="{{ route('messages.index', ['tab' => 'inbox']) }}"
                class="message-tab {{ $tab === 'inbox' ? 'active' : '' }}"
            >

                <i class="fa fa-inbox me-1"></i>

                Pesan Masuk

                @if($unreadCount > 0)

                    <span class="badge bg-primary ms-1">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>

                @endif

            </a>


            <a
                href="{{ route('messages.index', ['tab' => 'outbox']) }}"
                class="message-tab {{ $tab === 'outbox' ? 'active' : '' }}"
            >

                <i class="fa fa-paper-plane me-1"></i>

                Pesan Keluar

            </a>

        </div>


        {{-- TOOLBAR --}}
        <div class="message-toolbar">

            <div class="text-muted" style="font-size:11px;">

                @if($tab === 'inbox')
                    Pesan yang diterima
                @else
                    Pesan yang dikirim
                @endif

            </div>


            <form
                action="{{ route('messages.index') }}"
                method="GET"
                class="message-search"
            >

                <input
                    type="hidden"
                    name="tab"
                    value="{{ $tab }}"
                >

                <div class="input-group input-group-sm">

                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Cari pesan..."
                    >

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <i class="fa fa-search"></i>

                    </button>

                </div>

            </form>

        </div>


        {{-- MESSAGE LIST --}}
        <div class="message-list">

            @forelse($messages as $message)

                @php

                    $person = $tab === 'inbox'
                        ? $message->sender
                        : $message->recipient;

                    $initial = strtoupper(
                        substr(
                            $person->name ?? '?',
                            0,
                            1
                        )
                    );

                @endphp


                <a
                    href="{{ route('messages.show', $message->id) }}"
                    class="message-row
                    {{ $tab === 'inbox' && is_null($message->read_at)
                        ? 'unread'
                        : '' }}"
                >

                    <div class="message-avatar">

                        {{ $initial }}

                    </div>


                    <div class="message-row-content">

                        <div class="message-row-top">

                            <div class="message-person">

                                {{ $person->name ?? 'Pengguna' }}

                            </div>


                            <div class="message-time">

                                {{ $message->created_at?->diffForHumans() }}

                            </div>

                        </div>


                        <div class="message-subject">

                            {{ $message->subject }}

                        </div>


                        <div class="message-preview">

                            {{ $message->message }}

                        </div>

                    </div>


                    @if(
                        $tab === 'inbox' &&
                        is_null($message->read_at)
                    )

                        <div class="message-unread-dot"></div>

                    @endif

                </a>

            @empty

                <div class="message-empty">

                    <div class="message-empty-icon">

                        <i class="fa fa-envelope-open"></i>

                    </div>

                    <h5>

                        Belum ada pesan

                    </h5>

                    <p>

                        Pesan akan muncul di sini.

                    </p>

                </div>

            @endforelse

        </div>


        {{-- PAGINATION --}}
        @if($messages->hasPages())

            <div class="p-3 border-top">

                {{ $messages->links() }}

            </div>

        @endif

    </div>

</div>

@endsection