const { execFileSync } = require('node:child_process');
const { writeFileSync } = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '../../..');

function guide({ uri, name }) {
    if (uri.startsWith('api/')) return 'API';
    if (['assets.proserge-css', 'favicon', 'logo-proserge'].includes(name)) return 'RECURSO';
    const section = uri.split('/')[0];
    if (section === 'ficha-colaborador') return '05';
    if (section === 'personal') {
        if (name.startsWith('personal.habilitacion-minera.')) {
            return /\.(clinics|emo|scheduled)\.|\.scheduled$|\.exams\.category$|\.bulk-(preview|confirm|recheck|configure-requirement)$/.test(name) ? '09' : '08';
        }
        if (/^personal\.(contratos|contrato-formatos|contrato-datos)\./.test(name)) return '07';
        if (name.startsWith('personal.documentos.')) return '06';
        if (/^personal\.(fichas|ingresos|actualizacion)\./.test(name)) return '04';
        return '03';
    }
    if (section === 'epps') return /^epps\.(inventory|catalogo|operations|legacy)\./.test(name) ? '20' : '19';
    return {
        '': '00', login: '00', logout: '00', inicio: '01', perfil: '02', bienestar: '10',
        'rq-mina': '11', 'rq-proserge': '12', 'man-power': '13', 'mi-asistencia': '14',
        'mi-asistencia-mobile': '14', asistencia: '15', faltas: '16', evaluaciones: '17',
        logistica: '18', transporte: '21', 'herramientas-parada': '22', catalogos: '23',
        usuarios: '24', seguridad: '25', notificaciones: '26',
    }[section];
}

const routes = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', [
    'artisan', 'route:list', '--except-vendor', '--json',
], { cwd: root, encoding: 'utf8' }));
const csv = [['Guía', 'Métodos', 'Ruta', 'Nombre', 'Middleware']];
const counts = {};
for (const route of routes) {
    const owner = guide(route);
    if (!owner) throw new Error(`Ruta sin guía asignada: ${route.uri}`);
    counts[owner] = (counts[owner] || 0) + 1;
    csv.push([owner, route.method, route.uri, route.name, route.middleware.join(' | ')]);
}
const content = csv.map(row => row.map(value => `"${String(value ?? '').replaceAll('"', '""')}"`).join(',')).join('\n');
writeFileSync(path.resolve(__dirname, '../INVENTARIO_RUTAS.csv'), `\uFEFF${content}\n`);
console.log(JSON.stringify({ routes: routes.length, counts }));
