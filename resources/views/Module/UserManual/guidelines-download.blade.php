@extends('layouts.app')

@section('content')

<div class="card report-card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h6 class="report-title mb-0 ps-3">
            <i class="fa-solid fa-book-open me-2"></i>Guidelines Download
        </h6>
    </div>

    <div class="card-body p-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-primary">
                    <tr>
                        <th scope="col" class="text-center" style="width: 80px;">No.</th>
                        <th scope="col">File Name</th>
                        <th scope="col" class="text-center" style="width: 160px;">File Size</th>
                        <th scope="col" class="text-center" style="width: 180px;">Download</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <i class="fa-regular fa-file-pdf text-danger me-2" aria-hidden="true"></i>
                                {{ $document['name'] }}
                            </td>
                            <td class="text-center">{{ $document['size'] }}</td>
                            <td class="text-center">
                                <a href="{{ $document['url'] }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-download me-1" aria-hidden="true"></i>Download
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                No documents are available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
