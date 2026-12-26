@php
    $changes = $activity->changes();
    $attributes = $changes['attributes'] ?? [];
    $old = $changes['old'] ?? [];
    $allKeys = array_unique(array_merge(array_keys($attributes), array_keys($old)));
@endphp

<div class="space-y-3">
    @if (empty($allKeys))
        <p class="text-sm text-gray-500">No changed attributes recorded.</p>
    @else
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th class="text-left py-1">Field</th>
                    <th class="text-left py-1">Before</th>
                    <th class="text-left py-1">After</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($allKeys as $key)
                    <tr class="border-b">
                        <td class="py-1 font-medium">{{ $key }}</td>
                        <td class="py-1 text-red-600">{{ is_array($old[$key] ?? null) ? json_encode($old[$key]) : ($old[$key] ?? '—') }}</td>
                        <td class="py-1 text-green-600">{{ is_array($attributes[$key] ?? null) ? json_encode($attributes[$key]) : ($attributes[$key] ?? '—') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (filled($activity->properties?->get('ip')))
        <p class="text-xs text-gray-500">IP: {{ $activity->properties->get('ip') }}</p>
    @endif
</div>