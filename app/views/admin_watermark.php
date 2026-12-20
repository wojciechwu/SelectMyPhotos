<?php
$type = $wm['type'] ?? 'text';
$value = fn (string $name, int $default) => (int) ($wm[$name] ?? $default);
$points = ['lewy górny róg', 'góra, środek', 'prawy górny róg', 'lewa strona', 'środek', 'prawa strona', 'lewy dolny róg', 'dół, środek', 'prawy dolny róg'];
$back = $gallery ? "/admin/gallery/{$gallery['id']}" : '/admin';
?>
<header class="bar">
    <a class="btn bar-back" href="<?= e(url($back)) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 6l-6 6 6 6"/></svg><?= $gallery ? 'Wróć do galerii' : 'Wszystkie galerie' ?></a>
    <div class="bar-who">
        <strong>Znak wodny</strong>
    </div>
</header>
<main class="admin">
    <form class="wm" id="wm" action="<?= e(url('/admin/watermark')) ?>" data-image="<?= $wm ? e(url('/admin/watermark/image') . '?v=' . $wm['version']) : '' ?>" data-saved-type="<?= $wm ? e($type) : '' ?>">
        <div>
            <div class="wm-stage" id="stage">
<?php if ($sample): ?>
                <img src="<?= e(url("/photo/{$sample['id']}/preview")) ?>" alt="Przykładowe zdjęcie" id="stage-photo" draggable="false">
<?php endif ?>
                <img class="wm-mark" id="mark" alt="" draggable="false" hidden>
            </div>
            <p class="meta">Kliknij zdjęcie lub przeciągnij znak w miejsce, w którym ma się znaleźć. Na każdym zdjęciu, poziomym i pionowym, trafi w to samo miejsce kadru.</p>
        </div>

        <div class="wm-controls card">
            <fieldset>
                <legend>Co ma być znakiem?</legend>
                <label class="check"><input type="radio" name="type" value="text" <?= $type === 'text' ? 'checked' : '' ?>> Napis</label>
                <label class="check"><input type="radio" name="type" value="file" <?= $type === 'file' ? 'checked' : '' ?>> Plik SVG lub PNG</label>
            </fieldset>
            <div id="for-text" class="wm-group">
                <label>Tekst <input name="text" id="text" maxlength="100" value="<?= e($wm['text'] ?? '') ?>" placeholder="np. Jan Kowalski Fotografia"></label>
                <label>Kolor napisu
                    <select name="color" id="color">
                        <option value="white">Biały</option>
                        <option value="black" <?= ($wm['color'] ?? '') === 'black' ? 'selected' : '' ?>>Czarny</option>
                    </select>
                </label>
            </div>
            <div id="for-file" class="wm-group">
                <label>Plik ze znakiem <input type="file" id="file" accept=".svg,.png,image/svg+xml,image/png"></label>
                <span class="meta">Najlepiej z przezroczystym tłem.<?= $wm && $type === 'file' ? ' Obecny plik zostanie, dopóki nie wskażesz nowego.' : '' ?></span>
            </div>
            <fieldset>
                <legend>Położenie</legend>
                <div class="wm-grid" id="grid">
<?php foreach ($points as $i => $label): ?>
                    <button type="button" data-x="<?= $i % 3 * 50 ?>" data-y="<?= intdiv($i, 3) * 50 ?>" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"></button>
<?php endforeach ?>
                </div>
            </fieldset>
            <label>Wielkość: <output id="size-out"></output><input type="range" name="size" id="size" min="5" max="100" value="<?= $value('size', 30) ?>"></label>
            <label>Krycie: <output id="opacity-out"></output><input type="range" name="opacity" id="opacity" min="10" max="100" value="<?= $value('opacity', 60) ?>"></label>
            <input type="hidden" name="x" id="x" value="<?= $value('x', 100) ?>">
            <input type="hidden" name="y" id="y" value="<?= $value('y', 100) ?>">
            <label class="check"><input type="checkbox" name="downloads" <?= $wm['downloads'] ?? true ? 'checked' : '' ?>> Nakładaj też na zdjęcia pobierane przez klienta</label>
            <p class="errors" id="wm-error" role="alert"></p>
            <button class="btn btn-main" id="wm-save">Zapisz znak wodny</button>
            <p class="meta">Twoje pliki zostają czyste. Znak widzą tylko osoby, dla których włączysz go w galerii.</p>
        </div>
    </form>
</main>
