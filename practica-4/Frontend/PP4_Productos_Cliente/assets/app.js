// UI compartida: solo el archivo transport.js cambia entre AJAX y Fetch.
// PP4: se conserva el CRUD de categorias del ejemplo y se agrega el CRUD de productos.
const $id = id => document.getElementById(id);
const stage = CONFIG.stage;
let token = '', role = stage < 3 ? 'admin' : '', busy = false;
let categorias = []; // ultima lista recibida de GET /categorias (alimenta el selector de productos)
$id('endpoint').textContent = CONFIG.api;
function message(text, error=false) {
    $id('message').textContent = text;
    $id('message').className = 'status alert ' + (error ? 'alert-danger' : 'alert-success');
}
async function call(method, path, body) {
    try {
        const r = await window.request(method, path, body, token);
        const safe = r.data?.data?.token ? {...r.data, data:{...r.data.data, token:'[oculto]'}} : r.data;
        $id('inspector').textContent = `${method} ${path} | HTTP ${r.status}\n` + JSON.stringify(safe,null,2);
        if (r.status < 200 || r.status >= 300) {
            if (r.status === 401 && stage === 3 && token) clearSession();
            throw new Error(r.data?.error || 'Error HTTP ' + r.status);
        }
        return r.data?.data;
    } catch (e) {
        if (e instanceof TypeError || e.name === 'TimeoutError') {
            $id('inspector').textContent = `${method} ${path} | sin respuesta accesible`;
            throw new Error('Revise que la API este activa y CORS permita Origin: null para archivos locales.');
        }
        if (e.message.startsWith('Sin respuesta')) $id('inspector').textContent = `${method} ${path} | sin respuesta accesible`;
        throw e;
    }
}
function resetForm() { const form=$id('categoryForm'); if (!form) return; form.reset(); form.elements.id.value=''; $id('formTitle').textContent='Nueva categoria'; }
function resetProductForm() { const form=$id('productForm'); if (!form) return; form.reset(); form.elements.id.value=''; $id('productFormTitle').textContent='Nuevo producto'; }
function clearSession() {
    token=''; role=''; categorias=[];
    $id('workspace').hidden=true; $id('productWorkspace').hidden=true;
    $id('sessionBox').hidden=true; $id('loginBox').hidden=false;
    $id('rows').replaceChildren(); $id('productRows').replaceChildren();
    resetForm(); resetProductForm();
}
function makeButton(label, handler, danger=false) {
    const b=document.createElement('button'); b.type='button'; b.className='btn btn-sm '+(danger?'btn-danger':'btn-outline'); b.textContent=label; b.addEventListener('click',()=>run(handler)); return b;
}
function emptyRow(body, cols, text) {const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=cols;td.textContent=text;tr.append(td);body.append(tr);}

// ======================= CATEGORIAS (ejemplo docente) =======================
async function load() {
    const list=await call('GET','/categorias');
    categorias=list; fillCategorySelect();
    const body=$id('rows'); body.replaceChildren();
    for (const row of list) {
        const tr=document.createElement('tr');
        for (const value of [row.id,row.nombre,row.descripcion]) {
            const td=document.createElement('td'); td.textContent=String(value); tr.append(td); // XSS: nunca innerHTML con datos
        }
        const actions=document.createElement('td'); actions.className='actions';
        actions.append(makeButton('Ver',async()=>{const data=await call('GET','/categorias/'+row.id); message('Categoria: '+data.nombre+' | '+data.descripcion);}));
        if (stage>1 && role==='admin') {
            actions.append(makeButton('Editar',async()=>{const data=await call('GET','/categorias/'+row.id); const form=$id('categoryForm'); form.elements.id.value=data.id; form.elements.nombre.value=data.nombre; form.elements.descripcion.value=data.descripcion; $id('formTitle').textContent='Editar categoria '+data.id; form.elements.nombre.focus();}));
            actions.append(makeButton('Eliminar',async()=>{if(!confirm('Eliminar '+row.nombre+'?')) return; await call('DELETE','/categorias/'+row.id); resetForm(); await load(); message('Categoria eliminada.');},true));
        }
        tr.append(actions); body.append(tr);
    }
    if (!list.length) emptyRow(body, 4, 'No hay categorias.');
}

// ======================= PRODUCTOS (PP4) =======================
// Las opciones del selector salen de GET /categorias: no hay categorias codificadas a mano.
function fillCategorySelect() {
    const select=$id('categoria_id'); if (!select) return;
    const current=select.value;
    const first=document.createElement('option'); first.value=''; first.textContent='Seleccione una categoria';
    select.replaceChildren(first);
    for (const c of categorias) {
        const option=document.createElement('option'); option.value=String(c.id); option.textContent=c.nombre; select.append(option);
    }
    if ([...select.options].some(o=>o.value===current)) select.value=current;
}
const money = new Intl.NumberFormat('es-CR', {style:'currency', currency:'CRC', minimumFractionDigits:2});
async function loadProducts() {
    const list=await call('GET','/productos');
    const body=$id('productRows'); body.replaceChildren();
    for (const row of list) {
        const tr=document.createElement('tr');
        for (const value of [row.id,row.nombre,money.format(row.precio),row.existencias,row.categoria]) {
            const td=document.createElement('td'); td.textContent=String(value); tr.append(td); // salida segura con textContent
        }
        const actions=document.createElement('td'); actions.className='actions';
        actions.append(makeButton('Ver',async()=>{const p=await call('GET','/productos/'+row.id); message('Producto: '+p.nombre+' | '+money.format(p.precio)+' | Existencias: '+p.existencias+' | Categoria: '+p.categoria);}));
        if (stage>1 && role==='admin') {
            actions.append(makeButton('Editar',async()=>{
                const p=await call('GET','/productos/'+row.id); const form=$id('productForm');
                form.elements.id.value=p.id; form.elements.nombre.value=p.nombre; form.elements.precio.value=p.precio.toFixed(2);
                form.elements.existencias.value=p.existencias; form.elements.categoria_id.value=String(p.categoria_id);
                $id('productFormTitle').textContent='Editar producto '+p.id; form.elements.nombre.focus();
            }));
            actions.append(makeButton('Eliminar',async()=>{if(!confirm('Eliminar el producto '+row.nombre+'?')) return; await call('DELETE','/productos/'+row.id); resetProductForm(); await loadProducts(); message('Producto eliminado.');},true));
        }
        tr.append(actions); body.append(tr);
    }
    if (!list.length) emptyRow(body, 6, 'No hay productos.');
}
// Convierte los campos a numero; un campo vacio o invalido viaja como null y el servidor responde 422.
function numberOrNull(value) { const n=Number(value); return value.trim()==='' || !Number.isFinite(n) ? null : n; }

async function run(work) {
    if(busy)return; busy=true;
    const buttons=[...document.querySelectorAll('button')]; buttons.forEach(b=>b.disabled=true);
    try {await work();} catch(e){message(e.message,true);} finally {busy=false; buttons.forEach(b=>b.disabled=false);}
}
$id('reload').addEventListener('click',()=>run(async()=>{await load();message('Listado actualizado.');}));
$id('reloadProducts').addEventListener('click',()=>run(async()=>{await load();await loadProducts();message('Productos actualizados.');}));
if(stage>1){
    $id('cancel').addEventListener('click',resetForm);
    $id('categoryForm').addEventListener('submit',e=>{e.preventDefault();run(async()=>{
        const form=e.currentTarget || $id('categoryForm'); const id=form.elements.id.value;
        const data={nombre:form.elements.nombre.value,descripcion:form.elements.descripcion.value};
        await call(id?'PUT':'POST','/categorias'+(id?'/'+id:''),data);
        resetForm(); await load(); await loadProducts(); message(id?'Categoria actualizada.':'Categoria creada.');
    });});
    $id('cancelProduct').addEventListener('click',resetProductForm);
    $id('productForm').addEventListener('submit',e=>{e.preventDefault(); const form=e.currentTarget; run(async()=>{
        const id=form.elements.id.value;
        const data={
            nombre:form.elements.nombre.value,
            precio:numberOrNull(form.elements.precio.value),
            existencias:numberOrNull(form.elements.existencias.value),
            categoria_id:numberOrNull(form.elements.categoria_id.value)
        };
        await call(id?'PUT':'POST','/productos'+(id?'/'+id:''),data);
        resetProductForm(); await loadProducts(); message(id?'Producto actualizado.':'Producto creado.');
    });});
}
if(stage===3){
    $id('login').addEventListener('submit',e=>{e.preventDefault(); const form=e.currentTarget;run(async()=>{
        const data=await call('POST','/sesion',{usuario:form.elements.usuario.value,clave:form.elements.clave.value});
        token=data.token;role=data.rol;form.reset();$id('loginBox').hidden=true;$id('sessionBox').hidden=false;$id('who').textContent=data.usuario+' | '+role;
        $id('workspace').hidden=false;$id('editor').hidden=role!=='admin';$id('workspace').classList.toggle('readonly',role!=='admin');
        $id('productWorkspace').hidden=false;$id('productEditor').hidden=role!=='admin';$id('productWorkspace').classList.toggle('readonly',role!=='admin');
        await load();await loadProducts();message('Sesion iniciada.');
    });});
    $id('logout').addEventListener('click',()=>run(async()=>{await call('DELETE','/sesion');clearSession();message('Sesion cerrada.');}));
}else run(async()=>{await load();await loadProducts();});
