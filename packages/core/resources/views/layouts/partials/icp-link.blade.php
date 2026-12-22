@if(filled($coreIcpNumber ?? null))
    <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer" class="{{ $class ?? '' }}">{{ $coreIcpNumber }}</a>
@endif
