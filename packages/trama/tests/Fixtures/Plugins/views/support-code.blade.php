@php /** @var \Trama\Tests\Fixtures\Plugins\SupportCodeViewData $data */ @endphp

<p class="acme-support-code">
    Need help{{ $data->person === null ? '' : ", {$data->person}" }}? Quote the code {{ $data->code }}.
</p>
