@extends('layouts.public')

@section('title', 'Access Denied (403)')

@section('header')
    <div class="container py-3 d-flex align-items-center justify-content-between">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ is_file(public_path('images/bel-logo.png')) ? asset('images/bel-logo.png') : asset('images/bel-emblem.svg') }}" alt="Bharat Electronics Limited" style="height: 36px; width: auto;">
        </a>
        <a href="{{ route('home') }}" class="btn btn-bel-outline btn-sm">Return Home</a>
    </div>
@endsection

@section('content')
    <div class="container py-5">
        <div class="bel-card mx-auto text-center p-5" style="max-width: 560px; border-top: 4px solid var(--bel-danger);">
            <div class="bel-empty-icon mx-auto mb-3" style="background: var(--bel-danger-bg); color: var(--bel-danger); width: 72px; height: 72px; font-size: 2rem;">
                <i class="bi bi-shield-slash"></i>
            </div>
            <div class="bel-eyebrow text-danger mb-2">HTTP 403 &bull; Access Restricted</div>
            <h1 class="h3 fw-bold mb-2">Authorisation Required</h1>
            <p class="text-secondary small mb-4">
                {{ $exception->getMessage() ?: 'Your current role or SBU scope does not permit access to this record. This access restriction is enforced server-side and may be recorded in the audit trail.' }}
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ url()->previous() }}" class="btn btn-bel-outline"><i class="bi bi-arrow-left me-1"></i> Go Back</a>
                <a href="{{ route('home') }}" class="btn btn-bel-primary">Portal Home</a>
            </div>
        </div>
    </div>
@endsection
