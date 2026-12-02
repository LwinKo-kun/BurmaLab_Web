<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'fluids',
    'Fluid Dynamics Lab - Physics Simulations Lab',
    'Grade 12 Ch.3',
    'Fluid Dynamics (Continuity & Bernoulli)',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="300" class="w-full max-w-[600px] rounded-xl bg-slate-50 border border-slate-200"></canvas>
            </div>
            
            <div class="space-y-6">
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Fluid Telemetry</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Flow Rate (Q = Av):</span><div class="font-mono text-sm"><span id="statFlow" class="text-emerald-400">0.0</span> m³/s</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Velocity 2 (v₂):</span><div class="font-mono text-sm"><span id="statV2" class="text-sky-400">0.0</span> m/s</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Pressure Drop (ΔP):</span><div class="font-mono text-sm"><span id="statPressure" class="text-rose-400">0</span> Pa</div></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Pipe Controls</h2>
                    <div class="space-y-5">
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Input Velocity (v₁):</label><span id="v1Val" class="text-indigo-600 font-medium">2.0 m/s</span></div>
                            <input type="range" id="v1Input" min="1.0" max="5.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Area 1 (A₁):</label><span id="a1Val" class="text-indigo-600 font-medium">10 m²</span></div>
                            <input type="range" id="a1Input" min="5" max="15" step="1" value="10" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Area 2 (A₂):</label><span id="a2Val" class="text-indigo-600 font-medium">5 m²</span></div>
                            <input type="range" id="a2Input" min="2" max="15" step="1" value="5" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
lab_shell_end('/js/fluids.js');
