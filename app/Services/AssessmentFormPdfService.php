<?php

namespace App\Services;

use App\Models\Evaluation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Produce an on-demand form from the recorded scores and current rubric. */
class AssessmentFormPdfService
{
    /**
     * Use placement-specific tasks and the stored weighted result, including historical components.
     *
     * @param Evaluation $evaluation Authorized result.
     * @return View Printable form with ordered scores.
     */
    public function form(Evaluation $evaluation): View
    {
        $evaluation->loadMissing(['placement.intern.user', 'placement.intern.institution', 'placement.subdivision', 'details.gradeComponent']);
        $placement = $evaluation->placement;
        $intern = $placement->intern;
        $tasks = $placement->tasks()->orderBy('id')->limit(5)->pluck('title')->implode("\n");
        $identity = [
            'Nama Peserta Magang' => $intern->user->name,
            'Nomor Induk Mahasiswa' => $intern->student_number,
            'No Hp Mahasiswa' => $intern->phone,
            'Nama Universitas/Perguruan Tinggi' => $intern->institution?->name ?: $intern->institution_name,
            'Program Studi Mahasiswa' => $intern->major,
            'Jangka Waktu Magang' => $placement->start_date->translatedFormat('j F Y').' s.d. '.$placement->end_date->translatedFormat('j F Y'),
            'Deskripsi Tugas selama Magang' => Str::limit($tasks, 400),
            'Keterangan lainnya' => null,
        ];
        $details = $evaluation->details->sortBy([['gradeComponent.sort_order', 'asc'], ['grade_component_id', 'asc']]);

        return view('pdf.formulir-penilaian', compact('placement', 'identity', 'details', 'evaluation'));
    }

    /**
     * Render locally without remote resources or persistent files.
     *
     * @param Evaluation $evaluation Authorized result.
     * @return Response Letter portrait PDF attachment.
     */
    public function download(Evaluation $evaluation): Response
    {
        $html = $this->form($evaluation)->render();
        $intern = $evaluation->placement->intern;
        $nim = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $intern->student_number);
        $name = Str::slug($intern->user->name);

        return Pdf::setOption('isRemoteEnabled', false)->loadHTML($html)->setPaper('letter', 'portrait')
            ->download("formulir-penilaian-{$nim}-{$name}.pdf");
    }
}
