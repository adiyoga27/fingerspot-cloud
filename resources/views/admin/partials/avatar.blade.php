<span class="avatar {{ $size ?? '' }}">
  @if (! empty($employee->avatar))
    <img src="{{ asset('storage/'.$employee->avatar) }}" alt="" onerror="this.remove()">
  @endif
  {{ strtoupper(mb_substr($employee->name, 0, 1)) }}
</span>
