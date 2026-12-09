@if($paginator->hasPages())
<nav class="row" aria-label="التنقل بين الصفحات">
  @if($paginator->onFirstPage())
    <span class="btn sm" style="opacity:.5">السابق</span>
  @else
    <a class="btn sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>
  @endif
  <span class="muted">صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }} · {{ $paginator->total() }} سجل</span>
  @if($paginator->hasMorePages())
    <a class="btn sm" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>
  @else
    <span class="btn sm" style="opacity:.5">التالي</span>
  @endif
</nav>
@endif
