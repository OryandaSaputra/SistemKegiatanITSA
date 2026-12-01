@extends('layouts.public')
@section('title','Akses Internal')
@section('content')<section class="center-state"><div class="empty-icon"><i data-lucide="lock-keyhole"></i></div><span class="eyebrow">AREA INTERNAL ITSA</span><h1>Silakan masuk terlebih dahulu</h1><p class="muted">Halaman pengajuan, pemeriksaan, dan riwayat hanya dapat diakses oleh pengguna yang telah terautentikasi.</p><a class="button button-primary" href="{{ route('login') }}">Masuk ke Sistem</a></section>@endsection
