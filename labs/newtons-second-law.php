<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'newtons-second-law',
    "Newton's Second Law - Physics Simulations Lab",
    'Grade 10 Ch.3',
    "Newton's Second Law (F = ma)",
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Left Column: Canvas & Buttons -->
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="300" class="w-full max-w-[600px] rounded-xl"></canvas>
                
                <div class="flex gap-4 mt-8 w-full justify-center">
                    <button id="startBtn" class="bg-indigo-500 hover:bg-indigo-600 text-white font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Apply Force</button>
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Reset</button>
                </div>
            </div>
            
            <!-- Right Column: Telemetry & Controls -->
            <div class="space-y-6">
                
                <!-- Telemetry Card (Dark Theme) -->
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Live Telemetry</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Net Force (F):</span>
                            <div class="font-mono text-sm">
                                <span id="statForce" class="text-emerald-400 font-semibold">20.0</span> <span class="text-slate-500 ml-2">N</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Mass (m):</span>
                            <div class="font-mono text-sm">
                                <span id="statMass" class="text-emerald-400 font-semibold">5.0</span> <span class="text-slate-500 ml-2">kg</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Velocity (v):</span>
                            <div class="font-mono text-sm">
                                <span id="statVel" class="text-emerald-400 font-semibold">0.00</span> <span class="text-slate-500 ml-2">m/s</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Acceleration (a):</span>
                            <div class="font-mono text-sm">
                                <span id="statAcc" class="text-emerald-400 font-semibold">4.00</span> <span class="text-slate-500 ml-2">m/s²</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Controls Card (Light Theme) -->
                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Controls</h2>
                    
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="forceInput">Applied Force:</label>
                                <span id="forceVal" class="text-indigo-600 font-medium">20 N</span>
                            </div>
                            <input type="range" id="forceInput" min="0" max="100" step="5" value="20" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="massInput">Object Mass:</label>
                                <span id="massVal" class="text-indigo-600 font-medium">5 kg</span>
                            </div>
                            <input type="range" id="massInput" min="1" max="20" step="1" value="5" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                    </div>
                </div>

            </div>
        </div>
<?php
lab_shell_end('/js/newtons-second-law.js');
