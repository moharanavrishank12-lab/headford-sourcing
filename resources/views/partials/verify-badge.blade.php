@if ($supplier->is_verified)
  <span class="badge badge-ok" title="Factory visited by our team; documents checked">Verified{{ $supplier->field_score ? ' ' . $supplier->field_score . '/10' : '' }}</span>
@else
  <span class="badge badge-grey">Visit pending</span>
@endif
