<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'incline',
    'Inclined Plane - Physics Simulations Lab',
    'Grade 10 Ch.3',
    'Inclined Plane & Force Resolution',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Left Column: Canvas & Buttons -->
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="350" class="w-full max-w-[600px] rounded-xl border border-slate-100 bg-slate-50"></canvas>
                
                <div class="flex gap-4 mt-8 w-full justify-center">
                    <button id="runBtn" class="bg-indigo-500 hover:bg-indigo-600 text-white font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Release Block</button>
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Reset Position</button>
                </div>
            </div>
            
            <!-- Right Column: Telemetry & Controls -->
            <div class="space-y-6">
                
                <!-- Telemetry Card (Dark Theme) -->
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Force Components</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center border-b border-slate-700/50 pb-2">
                            <span class="text-sm text-slate-300">Gravity (mg):</span>
                            <div class="font-mono text-sm"><span id="statGravity" class="text-slate-100 font-semibold">0.0</span> N</div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Parallel (mg·sinθ):</span>
                            <div class="font-mono text-sm"><span id="statParallel" class="text-sky-400 font-semibold">0.0</span> N</div>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-700/50 pb-2">
                            <span class="text-sm text-slate-300">Normal (mg·cosθ):</span>
                            <div class="font-mono text-sm"><span id="statNormal" class="text-emerald-400 font-semibold">0.0</span> N</div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Friction (f):</span>
                            <div class="font-mono text-sm"><span id="statFriction" class="text-amber-400 font-semibold">0.0</span> N</div>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-slate-700/50 mt-2">
                            <span class="text-sm text-slate-300">Net Acceleration:</span>
                            <div class="font-mono text-sm"><span id="statAcc" class="text-rose-400 font-bold text-base">0.00</span> m/s²</div>
                        </div>
                    </div>
                </div>

                <!-- Controls Card (Light Theme) -->
                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Parameters</h2>
                    
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500">Angle (θ):</label>
                                <span id="angleVal" class="text-indigo-600 font-medium">30°</span>
                            </div>
                            <input type="range" id="angleInput" min="0" max="60" step="1" value="30" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500">Mass (m):</label>
                                <span id="massVal" class="text-indigo-600 font-medium">5.0 kg</span>
                            </div>
                            <input type="range" id="massInput" min="1" max="20" step="1" value="5" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500">Friction (μ):</label>
                                <span id="muVal" class="text-indigo-600 font-medium">0.30</span>
                            </div>
                            <input type="range" id="muInput" min="0.0" max="0.8" step="0.05" value="0.30" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                    </div>
                </div>

            </div>
        </div>
<?php
lab_shell_end('/js/incline.js');
