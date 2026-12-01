@extends('layouts.app')
@section('title','Detail Riwayat Kegiatan')
@section('page-title','Detail Riwayat')
@section('content')
<div class="page-heading"><div><span class="eyebrow">ARSIP KEGIATAN</span><h1>Detail Riwayat Kegiatan</h1><p>Ringkasan kegiatan dan dokumen yang telah dikirim.</p></div><x-status-badge :stage="$event->stage"/></div>
<div class="panel"><div class="event-detail-banner"><div class="panel-icon"><i data-lucide="file-text"></i></div><div><h2>{{ $event->event_name }}</h2><span>{{ $event->applicant->name }} · {{ $event->event_date->translatedFormat('d F Y') }}</span></div></div><div class="detail-content"><h3>Deskripsi Kegiatan</h3><p>{{ $event->event_description }}</p><div class="detail-meta"><span><i data-lucide="map-pin"></i>{{ $event->event_location }}</span><span><i data-lucide="calendar"></i>{{ $event->submission_date->translatedFormat('d F Y') }}</span></div><hr><h3>Dokumen Lampiran</h3><div class="document-grid">@forelse($event->documents->sortByDesc('id') as $document)<x-document-card :document="$document" :label="str_replace('_',' ',ucfirst($document->document_type))"/>@empty<p class="muted">Belum ada dokumen.</p>@endforelse</div></div></div><div class="action-strip"><a href="{{ route('student.history.index') }}" class="button button-primary"><i data-lucide="arrow-left"></i>Kembali ke History</a></div>
@endsection
