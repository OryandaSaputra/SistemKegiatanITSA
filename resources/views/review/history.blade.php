@extends('layouts.app')
@section('title','History Kegiatan')
@section('page-title','History Kegiatan')
@section('content')
@php($base=auth()->user()->role)
<div class="page-heading"><div><span class="eyebrow">ARSIP ORGANISASI</span><h1>History Seluruh Kegiatan</h1><p>Daftar pengajuan kegiatan beserta status terakhirnya.</p></div></div>
<div class="panel table-panel"><div class="table-toolbar"><div><h2>Riwayat Kegiatan</h2><p>Semua pengajuan mahasiswa.</p></div><div class="table-search"><i data-lucide="search"></i><input type="search" placeholder="Cari kegiatan atau pengaju..." data-table-search="history-table"></div></div><div class="table-responsive"><table class="data-table" id="history-table"><thead><tr><th>Tanggal Kegiatan</th><th>Nama Acara</th><th>Pengaju</th><th>Tahap</th><th>Informasi</th></tr></thead><tbody>@forelse($events as $event)<tr><td data-label="Tanggal Kegiatan">{{ $event->event_date->format('d M Y') }}</td><td data-label="Nama Acara" class="cell-strong">{{ $event->event_name }}</td><td data-label="Pengaju">{{ $event->applicant->name }}</td><td data-label="Tahap"><x-status-badge :stage="$event->stage"/></td><td data-label="Informasi"><a class="icon-action" href="{{ route($base.'.history.show',$event) }}"><i data-lucide="info"></i></a></td></tr>@empty<tr><td colspan="5"><div class="table-empty">Belum ada data kegiatan.</div></td></tr>@endforelse</tbody></table></div></div><div class="pagination-wrap">{{ $events->links() }}</div>
@endsection
