@if($images->hasPages())
    <div hx-boost="true" hx-target="#media-panel" hx-swap="outerHTML" hx-push-url="true" hx-sync="#media-panel:replace">
        {{ $images->links('adminflow-core::pagination.nordic') }}
    </div>
@endif
