<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'torque',
    'Torque Lab - Physics Simulations Lab',
    'Grade 11 Ch.2',
    'Torque & Equilibrium',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="300" class="w-full max-w-[600px] rounded-xl bg-slate-50 border border-slate-100"></canvas>
                <div class="flex gap-4 mt-8 w-full justify-center">
                    <button id="releaseBtn" class="bg-indigo-500 hover:bg-indigo-600 text-white font-medium text-sm py-2.5 px-6 rounded-xl">Release Pivot</button>
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl">Lock & Reset</button>
                </div>
            </div>
            <div class="space-y-6">
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">System Telemetry</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Left Torque (τ₁):</span><div class="font-mono text-sm"><span id="statTorqueL" class="text-sky-400">0.0</span> N·m</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Right Torque (τ₂):</span><div class="font-mono text-sm"><span id="statTorqueR" class="text-rose-400">0.0</span> N·m</div></div>
                        <div class="flex justify-between pt-2 border-t border-slate-700/50 mt-2"><span class="text-sm text-slate-300">Status:</span><div class="font-mono text-sm"><span id="statStatus" class="text-amber-400 font-bold">LOCKED</span></div></div>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-[24px] shadow-sm space-y-4">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest">Left Side</h2>
                    <div><div class="flex justify-between text-sm mb-1"><label class="text-slate-500">Mass (m₁):</label><span id="mLVal" class="text-sky-500 font-medium">10 kg</span></div><input type="range" id="mLInput" min="5" max="50" step="5" value="10" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none"></div>
                    <div><div class="flex justify-between text-sm mb-1"><label class="text-slate-500">Distance (r₁):</label><span id="rLVal" class="text-sky-500 font-medium">2.0 m</span></div><input type="range" id="rLInput" min="0.5" max="5.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none"></div>
                    <hr class="border-slate-100 my-2">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest">Right Side</h2>
                    <div><div class="flex justify-between text-sm mb-1"><label class="text-slate-500">Mass (m₂):</label><span id="mRVal" class="text-rose-500 font-medium">10 kg</span></div><input type="range" id="mRInput" min="5" max="50" step="5" value="10" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none"></div>
                    <div><div class="flex justify-between text-sm mb-1"><label class="text-slate-500">Distance (r₂):</label><span id="rRVal" class="text-rose-500 font-medium">2.0 m</span></div><input type="range" id="rRInput" min="0.5" max="5.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none"></div>
                </div>
            </div>
        </div>
<?php
lab_shell_end('/js/torque.js');
