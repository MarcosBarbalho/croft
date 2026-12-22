{{-- Galeria no meio do post: as linhas da galeria dos projetos (fotos ampliam pelo x-data="gallery" do texto). --}}
<div class="content-gallery">
    @foreach ($rows as $row)
        <x-project-gallery-row :row="$row" />
    @endforeach
</div>
