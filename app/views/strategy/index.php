<?php
$totalItems   = array_sum(array_map(fn($c) => count($c['items']), $checklists));
$totalChecked = array_sum(array_map(fn($c) => count(array_filter($c['items'], fn($i) => $i['checked'])), $checklists));
$allDone      = $totalItems > 0 && $totalChecked === $totalItems;
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Stratégies</h1>
    <p class="page-sub mono">
      <?= count($checklists) ?> stratégie<?= count($checklists)>1?'s':'' ?>
      <?php if($totalItems>0): ?>
        · <span class="<?= $allDone?'up':'muted' ?>"><?= $totalChecked ?>/<?= $totalItems ?> conditions remplies</span>
        <?php if($allDone): ?> <span class="up">✓ Prêt à trader !</span><?php endif; ?>
      <?php endif; ?>
    </p>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <?php if(!empty($checklists)): ?>
      <form action="<?= APP_URL ?>/index.php/strategy/reset-all" method="POST">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
        <button type="submit" class="btn-sm mono"
                onclick="return confirm('Réinitialiser TOUTES les checklists ?')">
          ↺ Tout réinit.
        </button>
      </form>
    <?php endif; ?>
    <button class="btn-primary" onclick="document.getElementById('new-strat-form').classList.toggle('hidden')">
      + NOUVELLE STRATÉGIE
    </button>
  </div>
</div>

<!-- Formulaire nouvelle stratégie -->
<div id="new-strat-form" class="hidden" style="background:var(--surface);border:1px solid var(--border);
  border-radius:12px;padding:20px;margin-bottom:20px">
  <form action="<?= APP_URL ?>/index.php/strategy/create" method="POST"
        style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
    <div class="field" style="flex:1;min-width:200px">
      <label class="mono">NOM DE LA STRATÉGIE</label>
      <input type="text" name="name" required placeholder="ex: London Break, Scalping EMA..." autofocus/>
    </div>
    <button type="submit" class="btn-primary">CRÉER</button>
    <button type="button" class="btn-sm mono"
            onclick="document.getElementById('new-strat-form').classList.add('hidden')">Annuler</button>
  </form>
</div>

<?php if(empty($checklists)): ?>
  <div class="empty mono" style="margin-top:60px">
    <div style="font-size:32px;margin-bottom:12px">📋</div>
    Aucune stratégie créée.<br>
    <span style="margin-top:8px;display:block">Clique sur "+ NOUVELLE STRATÉGIE" pour commencer.</span>
  </div>
<?php else: ?>

<!-- Grille des checklists -->
<div class="strategy-grid">
  <?php foreach($checklists as $cl):
    $items       = $cl['items'];
    $total       = count($items);
    $checked     = count(array_filter($items, fn($i) => $i['checked']));
    $pct         = $total > 0 ? round($checked/$total*100) : 0;
    $allOk       = $total > 0 && $checked === $total;
    $editId      = 'edit-' . $cl['id'];
    $addId       = 'add-' . $cl['id'];
  ?>
    <div class="strategy-card <?= $allOk ? 'strategy-card--done' : '' ?>">

      <!-- Header -->
      <div class="strategy-card-header">
        <div style="flex:1;min-width:0">
          <!-- Nom (affichage) -->
          <div id="name-display-<?= $cl['id'] ?>" style="display:flex;align-items:center;gap:8px">
            <div class="strategy-name">
              <?= htmlspecialchars($cl['name']) ?>
              <span data-tick class="up" style="font-size:14px;display:<?= $allOk?'inline':'none' ?>">✓</span>
            </div>
            <button onclick="toggleEdit(<?= $cl['id'] ?>)" class="btn-icon mono"
                    style="font-size:10px;padding:3px 7px;flex-shrink:0" title="Renommer">✎</button>
          </div>
          <!-- Formulaire renommage -->
          <form id="<?= $editId ?>" action="<?= APP_URL ?>/index.php/strategy/rename" method="POST"
                style="display:none;gap:6px;align-items:center">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
            <input type="hidden" name="checklist_id" value="<?= $cl['id'] ?>"/>
            <input type="text" name="name" value="<?= htmlspecialchars($cl['name']) ?>"
                   style="flex:1;font-size:13px;padding:5px 9px" required/>
            <button type="submit" class="btn-sm mono" style="font-size:10px;padding:5px 10px">OK</button>
            <button type="button" class="btn-sm mono" style="font-size:10px;padding:5px 10px"
                    onclick="toggleEdit(<?= $cl['id'] ?>)">✕</button>
          </form>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:5px;flex-shrink:0">
          <!-- Reset -->
          <form action="<?= APP_URL ?>/index.php/strategy/reset" method="POST">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
            <input type="hidden" name="checklist_id" value="<?= $cl['id'] ?>"/>
            <button type="submit" class="btn-icon mono" style="font-size:11px;padding:4px 8px"
                    title="Réinitialiser" onclick="return confirm('Réinitialiser cette checklist ?')">↺</button>
          </form>
          <!-- Supprimer -->
          <form action="<?= APP_URL ?>/index.php/strategy/delete" method="POST">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
            <input type="hidden" name="checklist_id" value="<?= $cl['id'] ?>"/>
            <button type="submit" class="btn-icon btn-icon--del" style="font-size:11px;padding:4px 8px"
                    title="Supprimer" onclick="return confirm('Supprimer cette stratégie ?')">✕</button>
          </form>
        </div>
      </div>

      <!-- Barre de progression -->
      <?php if($total > 0): ?>
        <div style="margin:10px 0 6px">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span class="mono muted" style="font-size:10px">CONDITIONS</span>
            <span class="mono <?= $allOk?'up':'' ?>" data-counter style="font-size:10px">
              <?= $checked ?>/<?= $total ?> · <?= $pct ?>%
            </span>
          </div>
          <div style="height:4px;background:var(--surface3);border-radius:2px;overflow:hidden">
            <div data-bar style="height:100%;width:<?= $pct ?>%;border-radius:2px;transition:width .3s;
              background:<?= $allOk?'var(--green)':'var(--gold)' ?>"></div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Liste des items -->
      <div class="strategy-items" id="items-<?= $cl['id'] ?>">
        <?php if(empty($items)): ?>
          <div class="mono muted" style="font-size:12px;padding:8px 0;text-align:center">
            Aucune condition — ajoutes-en une ci-dessous
          </div>
        <?php else: foreach($items as $item): ?>
          <div class="strategy-item" id="item-<?= $item['id'] ?>">
            <!-- Mode affichage -->
            <div id="item-display-<?= $item['id'] ?>" style="display:flex;align-items:center;gap:6px;flex:1;min-width:0">
              <input type="checkbox" class="strat-check"
                     data-item="<?= $item['id'] ?>"
                     data-csrf="<?= htmlspecialchars($csrf_token) ?>"
                     <?= $item['checked'] ? 'checked' : '' ?>
                     style="width:16px;height:16px;accent-color:var(--green);cursor:pointer;flex-shrink:0"/>
              <span class="strategy-item-label <?= $item['checked']?'checked':'' ?>" style="flex:1;min-width:0;word-break:break-word">
                <?= htmlspecialchars($item['label']) ?>
              </span>
              <!-- Bouton crayon -->
              <button type="button" onclick="showItemEdit(<?= $item['id'] ?>)"
                      class="btn-icon" style="font-size:10px;padding:2px 6px;opacity:.4;flex-shrink:0;transition:opacity .15s"
                      onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.4"
                      title="Modifier">✎</button>
              <!-- Supprimer item -->
              <form action="<?= APP_URL ?>/index.php/strategy/item/delete" method="POST" style="display:inline;flex-shrink:0">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>"/>
                <button type="submit" class="btn-icon btn-icon--del"
                        style="font-size:10px;padding:2px 6px;opacity:.4;transition:opacity .15s"
                        onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.4"
                        onclick="return confirm('Supprimer cette condition ?')">✕</button>
              </form>
            </div>
            <!-- Mode édition (caché par défaut) -->
            <form id="item-edit-<?= $item['id'] ?>" action="<?= APP_URL ?>/index.php/strategy/item/rename" method="POST"
                  style="display:none;flex:1;gap:6px;align-items:center">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
              <input type="hidden" name="item_id" value="<?= $item['id'] ?>"/>
              <input type="text" name="label" value="<?= htmlspecialchars($item['label']) ?>"
                     style="flex:1;font-size:12px;padding:5px 8px" required/>
              <button type="submit" class="btn-sm mono" style="font-size:10px;padding:5px 10px;flex-shrink:0">OK</button>
              <button type="button" class="btn-sm mono" style="font-size:10px;padding:5px 8px;flex-shrink:0"
                      onclick="hideItemEdit(<?= $item['id'] ?>)">✕</button>
            </form>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Ajouter un item -->
      <div style="margin-top:10px;border-top:1px solid var(--border);padding-top:10px">
        <button class="mono muted" style="font-size:11px;background:none;border:none;cursor:pointer;
                letter-spacing:.5px;padding:4px 0;display:flex;align-items:center;gap:6px"
                onclick="toggleAdd(<?= $cl['id'] ?>)">
          <span style="font-size:14px">＋</span> AJOUTER UNE CONDITION
        </button>
        <form id="<?= $addId ?>" action="<?= APP_URL ?>/index.php/strategy/item/add" method="POST"
              style="display:none;margin-top:8px;gap:6px;align-items:center">
          <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>
          <input type="hidden" name="checklist_id" value="<?= $cl['id'] ?>"/>
          <input type="text" name="label" required placeholder="ex: RSI sous 30, EMA alignées..."
                 style="flex:1;font-size:12px;padding:7px 10px"
                 autocomplete="off"/>
          <button type="submit" class="btn-sm mono" style="font-size:11px;padding:7px 12px">OK</button>
          <button type="button" class="btn-sm mono" style="font-size:11px;padding:7px 10px"
                  onclick="toggleAdd(<?= $cl['id'] ?>)">✕</button>
        </form>
      </div>

    </div>
  <?php endforeach; ?>
</div>

<?php endif; ?>

<style>
.hidden{display:none!important}
.strategy-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px}
@media(max-width:500px){.strategy-grid{grid-template-columns:1fr}}

.strategy-card{background:var(--surface);border:1px solid var(--border);
  border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:4px;
  transition:border-color .2s}
.strategy-card--done{border-color:rgba(62,207,142,.35);background:rgba(62,207,142,.03)}

.strategy-card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:4px}
.strategy-name{font-size:15px;font-weight:700;letter-spacing:-.3px;word-break:break-word}

.strategy-items{display:flex;flex-direction:column;gap:2px;min-height:20px}
.strategy-item{display:flex;align-items:center;gap:6px;padding:6px 4px;border-radius:6px;
  transition:background .12s}
.strategy-item:hover{background:var(--surface2)}

.strategy-item-label{font-size:13px;line-height:1.4;transition:all .2s;word-break:break-word}
.strategy-item-label.checked{text-decoration:line-through;color:var(--muted2)}
</style>

<script>
// Token CSRF global (valide toute la session)
const CSRF = document.querySelector('input[name="_csrf"]') ? document.querySelector('input[name="_csrf"]').value : '';

function toggleEdit(id) {
  const d = document.getElementById('name-display-'+id);
  const f = document.getElementById('edit-'+id);
  const isHidden = f.style.display === 'none';
  d.style.display = isHidden ? 'none' : 'flex';
  f.style.display = isHidden ? 'flex' : 'none';
  if(isHidden) f.querySelector('input[name=name]').focus();
}

function toggleAdd(id) {
  const f = document.getElementById('add-'+id);
  const shown = f.style.display !== 'none';
  f.style.display = shown ? 'none' : 'flex';
  if(!shown) f.querySelector('input[name=label]').focus();
}

// Cocher/décocher via AJAX
document.addEventListener('change', function(e) {
  const cb = e.target;
  if (!cb.classList.contains('strat-check')) return;

  const itemId  = cb.dataset.item;
  const csrf    = cb.dataset.csrf;
  const card    = cb.closest('.strategy-card');
  const label   = cb.closest('.strategy-item').querySelector('.strategy-item-label');
  const checked = cb.checked;

  fetch('<?= APP_URL ?>/index.php/strategy/item/toggle', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: '_csrf=' + encodeURIComponent(csrf) + '&item_id=' + encodeURIComponent(itemId)
  })
  .then(r => {
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  })
  .then(data => {
    label.classList.toggle('checked', data.checked);
    cb.checked = data.checked;
    updateProgress(card);
  })
  .catch(err => {
    console.error('Toggle error:', err);
    cb.checked = !checked; // rollback
  });
});

function showItemEdit(id) {
  const display = document.getElementById('item-display-'+id);
  const form    = document.getElementById('item-edit-'+id);
  // Lire le label actuel depuis le span (toujours à jour après chaque modif)
  const span    = display.querySelector('.strategy-item-label');
  const label   = span ? span.textContent.trim() : '';
  display.style.display = 'none';
  form.style.display = 'flex';
  const input = form.querySelector('input[name=label]');
  input.value = label;
  input.focus();
  input.select();
}
function hideItemEdit(id) {
  document.getElementById('item-display-'+id).style.display = 'flex';
  document.getElementById('item-edit-'+id).style.display = 'none';
}

function updateProgress(card) {
  const checks  = card.querySelectorAll('.strat-check');
  const total   = checks.length;
  const done    = Array.from(checks).filter(c => c.checked).length;
  const pct     = total > 0 ? Math.round(done / total * 100) : 0;
  const allOk   = total > 0 && done === total;

  // Barre de progression (identifiée par data-bar)
  const bar = card.querySelector('[data-bar]');
  if (bar) {
    bar.style.width = pct + '%';
    bar.style.background = allOk ? 'var(--green)' : 'var(--gold)';
  }

  // Compteur (identifié par data-counter)
  const counter = card.querySelector('[data-counter]');
  if (counter) {
    counter.textContent = done + '/' + total + ' · ' + pct + '%';
    counter.className = 'mono ' + (allOk ? 'up' : '');
    counter.dataset.counter = '1';
  }

  // Checkmark dans le titre
  const tick = card.querySelector('[data-tick]');
  if (tick) tick.style.display = allOk ? 'inline' : 'none';

  // Style de la carte
  card.classList.toggle('strategy-card--done', allOk);
}
</script>
