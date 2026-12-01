@extends('layouts.app')
@section('title','Daftar Pengajuan Kegiatan')
@section('page-title','Mengajukan Kegiatan')
@section('content')
<div class="page-heading"><div><span class="eyebrow">PENGELOLAAN KEGIATAN</span><h1>Daftar Pengajuan Kegiatan</h1><p>Pantau tahap dan status pengajuan kegiatan Anda.</p></div><a href="{{ route('student.events.create') }}" class="button button-primary"><i data-lucide="plus"></i>Tambah Data</a></div>
<div class="submission-list">@forelse($events as $event)<a class="submission-card" href="{{ route('student.events.show',$event) }}"><div class="submission-symbol"><i data-lucide="calendar-check"></i></div><div class="submission-main"><h3>{{ $event->event_name }}</h3><span class="stage-label">{{ $event->stage_label }}</span></div><div class="submission-date"><small>Tanggal Pengajuan</small><strong>{{ $event->submission_date->format('d M Y') }}</strong></div><div class="submission-owner"><img src="{{ auth()->user()->avatar ?: asset('images/no-picture.jpg') }}" alt=""><strong>{{ auth()->user()->name }}</strong></div><x-status-badge :stage="$event->stage"/><i class="submission-arrow" data-lucide="chevron-right"></i></a>@empty<div class="empty-state"><div class="empty-icon"><i data-lucide="folder-open"></i></div><h3>Belum ada pengajuan aktif</h3><p>Mulai dengan mengajukan kegiatan baru.</p><a href="{{ route('student.events.create') }}" class="button button-primary">Buat Pengajuan</a></div>@endforelse</div>
<div class="pagination-wrap">{{ $events->links() }}</div>
@endsection
