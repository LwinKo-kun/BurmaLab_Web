<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'double-pulley',
    'Double Pulley System - Physics Simulations Lab',
    'Grade 11 Ch.2',
    'Double Pulley System & Mechanical Advantage',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Canvas Simulation Area -->
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="400" class="w-full max-w-[600px] rounded-xl bg-slate-50 border border-slate-100 cursor-grab active:cursor-grabbing"></canvas>
                <p class="text-xs text-slate-400 mt-3">💡 Click & drag the purple effort handle down to lift the load. Release to drop!</p>
                
                <div class="flex gap-4 mt-6 w-full justify-center">
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Reset Position</button>
                </div>
            </div>
            
            <!-- Telemetry & Controls -->
            <div class="space-y-6">
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">System Telemetry</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center"><span class="text-sm text-slate-300">Mechanical Advantage:</span><div class="font-mono text-sm"><span class="text-emerald-400 font-bold">2.0</span> MA</div></div>
                        <div class="flex justify-between items-center"><span class="text-sm text-slate-300">Load Weight (W):</span><div class="font-mono text-sm"><span id="statLoad" class="text-amber-400 font-bold">0.0</span> N</div></div>
                        <div class="flex justify-between items-center"><span class="text-sm text-slate-300">Effort Force (Fₑ):</span><div class="font-mono text-sm"><span id="statEffort" class="text-sky-400 font-semibold">0.0</span> N</div></div>
                        <div class="flex justify-between items-center pt-2 border-t border-slate-700/50 mt-2">
                            <span class="text-sm text-slate-300">Lift Height:</span>
                            <div class="font-mono text-sm"><span id="statHeight" class="text-indigo-400 font-semibold">0.00</span> m</div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Parameters</h2>
                    <div class="space-y-5">
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Load Mass (m):</label><span id="mVal" class="text-indigo-600 font-medium">10 kg</span></div>
                            <input type="range" id="mInput" min="2" max="40" step="2" value="10" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                    </div>
                </div>
            </div>

        </div>
<?php
lab_shell_end('/js/double-pulley.js?v=8');
