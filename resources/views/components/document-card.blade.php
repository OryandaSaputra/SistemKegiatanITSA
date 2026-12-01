@props(['document','label'])
<div class="document-card">
    <div class="document-icon"><i data-lucide="file-pdf"></i></div>
    <div class="document-meta"><span>{{ $label }}</span><strong title="{{ $document->original_name }}">{{ $document->original_name }}</strong><small>{{ $document->human_size }}</small></div>
    <div class="document-actions"><a href="{{ route('documents.show',$document) }}" target="_blank" rel="noopener" aria-label="Pratinjau dokumen"><i data-lucide="external-link"></i></a><a href="{{ route('documents.download',$document) }}" aria-label="Unduh dokumen"><i data-lucide="download"></i></a></div>
</div>
