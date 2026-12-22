{{-- Os mesmos números do gráfico em tabela (acessibilidade e conferência). --}}
@props(['rows', 'format' => 'count', 'heading' => '', 'valueHeading' => ''])
<details>
    <summary>{{ __('reports.show_table') }}</summary>
    <table class="tdash-table">
        <thead><tr><th>{{ $heading }}</th><th class="tdash-num">{{ $valueHeading ?? '' }}</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr><td>{{ $row['label'] }}</td><td class="tdash-num">{{ \App\Support\Reports\Format::value($row['value'], $format) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</details>
