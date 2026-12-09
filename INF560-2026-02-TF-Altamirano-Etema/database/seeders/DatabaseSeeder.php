<?php

namespace Database\Seeders;

use App\Models\Consulta;
use App\Models\Insumo;
use App\Models\Mascota;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Vacuna;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'veterinario', 'cliente'] as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@clinica.test'],
            ['name' => 'Admin Clinica', 'password' => bcrypt('password')]
        );
        $admin->assignRole('admin');

        $veterinario = User::firstOrCreate(
            ['email' => 'vet@clinica.test'],
            ['name' => 'Veterinario Clinica', 'password' => bcrypt('password')]
        );
        $veterinario->assignRole('veterinario');

        $cliente = User::firstOrCreate(
            ['email' => 'cliente@clinica.test'],
            ['name' => 'Cliente Clinica', 'password' => bcrypt('password')]
        );
        $cliente->assignRole('cliente');

        $servicios = collect([
            ['nombre' => 'Consulta General', 'descripcion' => 'Evaluación clínica integral', 'precio_base' => 50.00, 'duracion_minutos' => 30],
            ['nombre' => 'Vacunación', 'descripcion' => 'Aplicación de dosis preventiva', 'precio_base' => 35.00, 'duracion_minutos' => 20],
            ['nombre' => 'Baño Medicado', 'descripcion' => 'Higiene dermatológica especializada', 'precio_base' => 45.00, 'duracion_minutos' => 45],
            ['nombre' => 'Desparasitación', 'descripcion' => 'Control interno y externo', 'precio_base' => 25.00, 'duracion_minutos' => 15],
        ])->map(fn (array $item) => Servicio::firstOrCreate(['nombre' => $item['nombre']], $item));

        collect([
            ['nombre' => 'Amoxicilina 250mg', 'categoria' => 'medicamento', 'stock' => 40, 'precio_unitario' => 18.50],
            ['nombre' => 'Antipulgas Pipeta', 'categoria' => 'insumo', 'stock' => 30, 'precio_unitario' => 22.00],
            ['nombre' => 'Jeringa 3ml', 'categoria' => 'insumo', 'stock' => 100, 'precio_unitario' => 2.50],
        ])->each(fn (array $item) => Insumo::firstOrCreate(['nombre' => $item['nombre']], $item));

        $especies = ['perro', 'gato', 'conejo', 'ave'];
        $razas = ['Mestizo', 'Labrador', 'Siames', 'Poodle', 'Persa'];

        $actuales = Mascota::count();
        if ($actuales < 55) {
            for ($i = $actuales + 1; $i <= 55; $i++) {
                $duenoId = ($i % 2 === 0) ? $cliente->id : $admin->id;
                $especie = $especies[$i % count($especies)];
                $raza = $razas[$i % count($razas)];

                $mascota = Mascota::create([
                    'user_id' => $duenoId,
                    'nombre' => "Mascota {$i}",
                    'especie' => $especie,
                    'raza' => $raza,
                    'edad_meses' => ($i % 120) + 2,
                    'peso_kg' => round(3 + (($i % 25) * 1.1), 2),
                    'estado' => 'activo',
                    'foto_url' => null,
                ]);

                if ($i <= 15) {
                    $servicio = $servicios[$i % $servicios->count()];
                    $consulta = Consulta::create([
                        'mascota_id' => $mascota->id,
                        'veterinario_id' => $veterinario->id,
                        'fecha_consulta' => now()->subDays($i)->toDateString(),
                        'motivo' => "Control clínico #{$i}",
                        'diagnostico' => 'Estado general estable',
                        'costo_total' => $servicio->precio_base,
                        'estado' => 'atendida',
                    ]);
                    $consulta->servicios()->attach($servicio->id, [
                        'cantidad' => 1,
                        'precio_aplicado' => $servicio->precio_base,
                        'observaciones' => 'Aplicado en consulta',
                    ]);

                    Vacuna::create([
                        'mascota_id' => $mascota->id,
                        'nombre_vacuna' => 'Antirrábica',
                        'lote' => "LOTE-{$i}",
                        'fecha_aplicacion' => now()->subDays($i * 2)->toDateString(),
                        'proxima_dosis' => now()->addMonths(12)->toDateString(),
                        'observaciones' => 'Sin reacciones adversas',
                    ]);
                }
            }
        }
    }
}