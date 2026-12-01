@props(['stage'])
@php
$map = [
 'proposal_review'=>['Menunggu Review','warning'],'proposal_revision'=>['Revisi Proposal','danger'],
 'final_proposal'=>['Proposal Disetujui','success'],'lpj_upload'=>['Menunggu LPJ','info'],
 'lpj_review'=>['Review LPJ','warning'],'lpj_revision'=>['Revisi LPJ','danger'],
 'completed'=>['Selesai','success'],'rejected'=>['Ditolak','danger'],
 'pending'=>['Menunggu','warning'],'approved'=>['Diterima','success'],'revision'=>['Revisi','danger'],
];
[$label,$tone] = $map[$stage] ?? [ucfirst(str_replace('_',' ',$stage)),'neutral'];
@endphp
<span {{ $attributes->merge(['class'=>'status-badge tone-'.$tone]) }}>{{ $label }}</span>
