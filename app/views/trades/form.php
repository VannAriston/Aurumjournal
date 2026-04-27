<?php
$isEdit = !empty($trade);
$pairSuggestions = [
    'Métaux'  => ['XAU/USD','XAG/USD','XPT/USD'],
    'Forex'   => ['EUR/USD','GBP/USD','USD/JPY','USD/CHF','AUD/USD','USD/CAD','EUR/GBP','EUR/JPY','GBP/JPY'],
    'Indices' => ['US30','NAS100','SPX500','UK100','GER40','FRA40','JPN225'],
    'Crypto'  => ['BTC/USD','ETH/USD','XRP/USD','SOL/USD','BNB/USD'],
    'Énergie' => ['XTIUSD','XBRUSD','NATGAS'],
];
$screenshot = $isEdit ? ($trade['screenshot'] ?? null) : null;
?>
<div class="page-header">
  <div>
    <h1 class="page-title"><?= $isEdit?'Modifier le trade':'Nouveau trade' ?></h1>
    <p class="page-sub mono"><?= $isEdit?'ID #'.$trade['id']:date('d/m/Y') ?></p>
  </div>
  <a href="<?= APP_URL ?>/index.php/trades" class="btn-sm mono">← RETOUR</a>
</div>

<div class="form-card">
  <form action="<?= $action ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token) ?>"/>

    <div class="form-grid-2">
      <div class="field">
        <label class="mono">DATE</label>
        <input type="date" name="date" required value="<?= $isEdit?$trade['date']:date('Y-m-d') ?>"/>
      </div>
      <div class="field">
        <label class="mono">ACTIF / PAIRE</label>
        <input type="text" name="pair" id="pair-input" list="pair-list"
               value="<?= htmlspecialchars($isEdit?$trade['pair']:'XAU/USD') ?>"
               placeholder="XAU/USD, EUR/USD..." autocomplete="off"/>
        <datalist id="pair-list">
          <?php foreach($pairSuggestions as $grp=>$pairs): foreach($pairs as $p): ?>
            <option value="<?= $p ?>">
          <?php endforeach; endforeach; ?>
          <?php foreach($existingPairs as $p): ?><option value="<?= htmlspecialchars($p) ?>"><?php endforeach; ?>
        </datalist>
        <div class="pair-cats">
          <?php foreach($pairSuggestions as $grp=>$pairs): ?>
            <button type="button" class="pair-cat-btn mono" onclick="toggleGroup('<?= $grp ?>')"><?= $grp ?></button>
          <?php endforeach; ?>
        </div>
        <div id="pair-chips" class="pair-chips"></div>
      </div>
      <div class="field">
        <label class="mono">DIRECTION</label>
        <select name="direction">
          <option value="LONG"  <?= $isEdit&&$trade['direction']==='LONG'?'selected':'' ?>>↑ LONG</option>
          <option value="SHORT" <?= $isEdit&&$trade['direction']==='SHORT'?'selected':'' ?>>↓ SHORT</option>
        </select>
      </div>
      <div class="field">
        <label class="mono">RÉSULTAT</label>
        <select name="result" id="result-sel" onchange="handleResult(this.value)">
          <option value="win"  <?= $isEdit&&$trade['result']==='win'?'selected':'' ?>>WIN</option>
          <option value="loss" <?= $isEdit&&$trade['result']==='loss'?'selected':'' ?>>LOSS</option>
          <option value="be"   <?= $isEdit&&$trade['result']==='be'?'selected':'' ?>>B.E (Break Even)</option>
          <option value="slp"  <?= $isEdit&&isset($trade['result'])&&$trade['result']==='slp'?'selected':'' ?>>SL en profit</option>
        </select>
      </div>
      <div class="field">
        <label class="mono">P&L ($) <span id="pnl-hint" class="muted" style="font-size:10px"></span></label>
        <input type="number" name="pnl" id="pnl-inp" step="0.01"
               value="<?= $isEdit?abs($trade['pnl']):'' ?>" placeholder="ex: 45.50"/>
      </div>
      <div class="field">
        <label class="mono">RATIO R:R</label>
        <input type="text" name="rr" value="<?= htmlspecialchars($isEdit?($trade['rr']??''):'') ?>" placeholder="ex: 1:2"/>
      </div>
      <div class="field">
        <label class="mono">SETUP</label>
        <input type="text" name="setup" value="<?= htmlspecialchars($isEdit?($trade['setup']??''):'') ?>" placeholder="Breakout M5..."/>
      </div>
    </div>

    <div class="field" style="margin-top:14px">
      <label class="mono">NOTE</label>
      <textarea name="note" rows="3" placeholder="Observations, émotions, leçons..."><?= htmlspecialchars($isEdit?($trade['note']??''):'') ?></textarea>
    </div>

    <!-- Upload screenshot -->
    <div class="field" style="margin-top:14px">
      <label class="mono">CAPTURE D'ÉCRAN DU TRADE</label>
      <?php if($screenshot): ?>
        <div class="screenshot-preview">
          <img src="<?= APP_URL ?>/index.php/trades/screenshot?file=<?= urlencode($screenshot) ?>"
               alt="Capture du trade" class="sc-img" onclick="openImg(this.src)"/>
          <div class="sc-actions">
            <label class="btn-sm mono" style="cursor:pointer">
              🔄 Remplacer
              <input type="file" name="screenshot" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="previewNew(this)"/>
            </label>
            <label class="sc-del-label mono">
              <input type="checkbox" name="delete_screenshot" value="1" id="del-sc"/>
              Supprimer la capture
            </label>
          </div>
          <div id="new-preview" style="display:none;margin-top:8px">
            <p class="mono muted" style="font-size:11px;margin-bottom:4px">Nouvelle image :</p>
            <img id="new-preview-img" src="" alt="" style="max-width:200px;border-radius:6px"/>
          </div>
        </div>
      <?php else: ?>
        <div class="sc-upload-zone" id="upload-zone" onclick="document.getElementById('sc-file').click()">
          <div class="sc-upload-icon">📸</div>
          <div class="mono" style="font-size:12px;color:var(--muted2)">Clique ou glisse une image ici</div>
          <div class="mono" style="font-size:10px;color:var(--muted);margin-top:4px">JPG, PNG, GIF, WebP · max 5 Mo</div>
          <input type="file" id="sc-file" name="screenshot"
                 accept="image/jpeg,image/png,image/gif,image/webp"
                 style="display:none" onchange="previewNew(this)"/>
        </div>
        <div id="new-preview" style="display:none;margin-top:10px">
          <img id="new-preview-img" src="" alt="" class="sc-img"/>
          <button type="button" class="btn-sm mono" style="margin-top:6px;font-size:10px"
                  onclick="clearPreview()">✕ Retirer</button>
        </div>
      <?php endif; ?>
    </div>

    <div style="display:flex;gap:10px;margin-top:20px">
      <button type="submit" class="btn-primary"><?= $isEdit?'✓ METTRE À JOUR':'+ ENREGISTRER' ?></button>
      <a href="<?= APP_URL ?>/index.php/trades" class="btn-sm mono">Annuler</a>
    </div>
  </form>
</div>

<!-- Modal image plein écran -->
<div id="img-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:999;
  align-items:center;justify-content:center;cursor:zoom-out" onclick="this.style.display='none'">
  <img id="img-modal-src" src="" style="max-width:90vw;max-height:90vh;border-radius:8px;object-fit:contain"/>
</div>

<script>
const PS = <?= json_encode($pairSuggestions) ?>;
let ag = null;

function handleResult(v) {
  const i=document.getElementById('pnl-inp'), h=document.getElementById('pnl-hint');
  i.disabled = false;
  if      (v==='win')  h.textContent='(entrer positif)';
  else if (v==='loss') h.textContent='(entrer positif → mis en négatif)';
  else if (v==='be')   h.textContent='(0 ou légèrement positif/négatif)';
  else if (v==='slp')  h.textContent='(profit sécurisé ex: +50)';
}
function toggleGroup(g) {
  const c=document.getElementById('pair-chips');
  if(ag===g){c.innerHTML='';c.style.display='none';ag=null;return;}
  ag=g;
  c.innerHTML=(PS[g]||[]).map(p=>`<button type="button" class="pair-chip mono" onclick="setPair('${p}')">${p}</button>`).join('');
  c.style.display='flex';
}
function setPair(p){document.getElementById('pair-input').value=p;document.getElementById('pair-chips').innerHTML='';document.getElementById('pair-chips').style.display='none';ag=null;}
function previewNew(input) {
  if(!input.files[0]) return;
  const r=new FileReader();
  r.onload=e=>{
    document.getElementById('new-preview-img').src=e.target.result;
    document.getElementById('new-preview').style.display='block';
  };
  r.readAsDataURL(input.files[0]);
}
function clearPreview() {
  document.getElementById('sc-file').value='';
  document.getElementById('new-preview').style.display='none';
  document.getElementById('new-preview-img').src='';
}
function openImg(src) {
  document.getElementById('img-modal-src').src=src;
  document.getElementById('img-modal').style.display='flex';
}

// Drag & drop
const zone=document.getElementById('upload-zone');
if(zone){
  zone.addEventListener('dragover',e=>{e.preventDefault();zone.classList.add('sc-drag');});
  zone.addEventListener('dragleave',()=>zone.classList.remove('sc-drag'));
  zone.addEventListener('drop',e=>{
    e.preventDefault();zone.classList.remove('sc-drag');
    const f=e.dataTransfer.files[0];
    if(f&&f.type.startsWith('image/')){
      const dt=new DataTransfer();dt.items.add(f);
      const inp=document.getElementById('sc-file');
      inp.files=dt.files;previewNew(inp);
    }
  });
}
handleResult(document.getElementById('result-sel').value);
</script>
