@extends('layouts.superadmin')

@section('title', 'Student Management')

@section('content')
<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6" data-live-filter-root>
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">Student Management</h2>
    </div>

    <!-- Search & Filter Form -->
    <form method="GET" autocomplete="off" class="live-filter-form mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="grid grid-cols-1 md:grid-cols-4">
            <div class="relative md:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-gray-400">
                    <i class="bi bi-search text-sm"></i>
                </span>
                <input type="text" tabindex="-1" autocomplete="username" class="sr-only" aria-hidden="true">
                <input type="text" name="search" data-live-filter-input value="{{ request('search') }}" placeholder="Type a name, phone, email, or institution" autocomplete="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-form-type="other" class="w-full border-0 py-3.5 pl-11 pr-4 text-sm focus:outline-none focus:ring-0">
            </div>
            <select name="school_id" data-live-filter-change class="border-0 border-t border-gray-200 bg-gray-50 px-3 text-sm md:border-l md:border-t-0">
                <option value="">All Institutions</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}" {{ request('school_id') == $school->id ? 'selected' : '' }}>{{ $school->name }}</option>
                @endforeach
            </select>
            <select name="grade" data-live-filter-change class="border-0 border-t border-gray-200 bg-gray-50 px-3 text-sm md:border-l md:border-t-0">
                <option value="">All Grades</option>
                @foreach(($grades ?? []) as $grade)
                    <option value="{{ $grade }}" {{ request('grade') == $grade ? 'selected' : '' }}>{{ $grade }}</option>
                @endforeach
            </select>
            <select name="status" data-live-filter-change class="border-0 border-t border-gray-200 bg-gray-50 px-3 text-sm md:border-l md:border-t-0">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
    </form>

    <!-- Bulk Actions Form -->
    <form action="{{ route('superadmin.students.bulk-action') }}" method="POST" id="bulkActionForm">
        @csrf
        <div class="mb-4 flex items-center gap-2 p-3 bg-gray-50 rounded border border-gray-100" x-data="{ action: '' }">
            <span class="text-sm font-medium text-gray-600">Bulk Actions:</span>
            <select name="action" x-model="action" class="text-sm border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                <option value="">Select Action</option>
                <option value="block">Block Selected</option>
                <option value="unblock">Unblock Selected</option>
                <option value="transfer">Transfer Institution</option>
            </select>
            
            <select name="transfer_school_id" x-show="action === 'transfer'" class="text-sm border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200" style="display: none;">
                <option value="">Select Target Institution</option>
                @foreach($schools as $school)
                    <option value="{{ $school->id }}">{{ $school->name }}</option>
                @endforeach
            </select>

            <button type="submit" class="bg-gray-800 text-white px-3 py-1.5 rounded text-sm hover:bg-gray-700" :disabled="!action">Apply</button>
        </div>

    <div data-live-filter-results>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <input type="checkbox" onclick="document.querySelectorAll('.student-checkbox').forEach(c => c.checked = this.checked)">
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Institution</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($students as $student)
                <tr data-live-row data-search="{{ strtolower(trim(($student->name ?? '').' '.($student->email ?? '').' '.($student->phone_number ?? '').' '.($student->admission_number ?? '').' '.($student->grade ?? '').' '.($student->school->name ?? ''))) }}">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <input type="checkbox" name="selected_students[]" value="{{ $student->id }}" class="student-checkbox rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 h-10 w-10">
                                @if($student->photo)
                                <img class="h-10 w-10 rounded-full object-cover" src="{{ public_storage_url($student->photo) }}" alt="">
                                @else
                                <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                @endif
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900">{{ $student->name }}</div>
                                <div class="text-sm text-gray-500">{{ $student->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $student->school->name ?? 'N/A' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">Adm: {{ $student->admission_number ?? '-' }}</div>
                        <div class="text-sm text-gray-500">{{ $student->grade ?? '' }}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $student->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ ucfirst($student->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <a href="{{ route('superadmin.students.show', $student->id) }}" class="text-blue-600 hover:text-blue-900">View</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">No students found.</td>
                </tr>
                @endforelse
                <tr data-live-empty hidden>
                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No matching students.</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="mt-4" data-live-pager>
        {{ $students->links() }}
    </div>
    </div>
    </form>
</div>
@endsection