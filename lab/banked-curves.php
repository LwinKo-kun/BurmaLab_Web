<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'banked-curves',
    'Banked Curves Lab - Physics Simulations Lab',
    'Grade 12 Ch.2',
    'Forces in Circular Motion: Banked Curves',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="400" class="w-full max-w-[600px] rounded-xl bg-slate-50 border border-slate-200"></canvas>
            </div>
            
            <div class="space-y-6">
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Advanced Telemetry</h2>
                    <div class="space-y-3 border-b border-slate-700 pb-4 mb-4">
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Friction Force (F_f):</span><div class="font-mono text-sm"><span id="statFriction" class="text-rose-400">0</span> N</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Normal Force (F_n):</span><div class="font-mono text-sm"><span id="statNormal" class="text-sky-400">0</span> N</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Net Centripetal (F_c):</span><div class="font-mono text-sm"><span id="statCentripetal" class="text-amber-400">0</span> N</div></div>
                    </div>
                    <div>
                        <div class="text-[10px] text-slate-400 uppercase font-bold mb-2">Safe Speed Range</div>
                        <div class="font-mono text-sm flex justify-between text-emerald-400">
                            <span id="statVMin">Min: 0 m/s</span>
                            <span id="statVMax">Max: 0 m/s</span>
                        </div>
                        <div id="statusAlert" class="mt-3 text-center text-xs font-bold py-2 rounded-lg bg-emerald-500/20 text-emerald-400">VEHICLE STABLE</div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Track Parameters</h2>
                    <div class="space-y-5">
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Vehicle Speed (v):</label><span id="vVal" class="text-indigo-600 font-medium">15 m/s</span></div>
                            <input type="range" id="vInput" min="0" max="40" step="1" value="15" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Bank Angle (θ):</label><span id="thetaVal" class="text-indigo-600 font-medium">20°</span></div>
                            <input type="range" id="thetaInput" min="0" max="45" step="1" value="20" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Friction Coeff (μ):</label><span id="muVal" class="text-indigo-600 font-medium">0.5</span></div>
                            <input type="range" id="muInput" min="0.0" max="1.0" step="0.1" value="0.5" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Turn Radius (r):</label><span id="rVal" class="text-indigo-600 font-medium">50 m</span></div>
                            <input type="range" id="rInput" min="20" max="150" step="5" value="50" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
lab_shell_end('/js/banked-curves.js');
