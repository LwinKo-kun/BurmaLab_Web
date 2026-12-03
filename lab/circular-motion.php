<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'circular-motion',
    'Uniform Circular Motion - Physics Simulations Lab',
    'Grade 11 Ch.1',
    'Uniform Circular Motion',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Left Column: Canvas & Buttons -->
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="500" height="350" class="w-full max-w-[500px] rounded-xl"></canvas>
                
                <div class="flex gap-4 mt-8 w-full justify-center">
                    <button id="toggleBtn" class="bg-indigo-500 hover:bg-indigo-600 text-white font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Start / Pause</button>
                    <button id="vectorsBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Toggle Vectors</button>
                </div>
            </div>
            
            <!-- Right Column: Telemetry & Controls -->
            <div class="space-y-6">
                
                <!-- Telemetry Card (Dark Theme) -->
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Live Telemetry</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Period (T):</span>
                            <div class="font-mono text-sm">
                                <span id="statPeriod" class="text-emerald-400 font-semibold">0.00</span> <span class="text-slate-500 ml-1">s</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Centripetal Accel (a_c):</span>
                            <div class="font-mono text-sm">
                                <span id="statAcc" class="text-amber-400 font-semibold">0.00</span> <span class="text-slate-500 ml-1">m/s²</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Centripetal Force (F_c):</span>
                            <div class="font-mono text-sm">
                                <span id="statForce" class="text-rose-400 font-semibold">0.0</span> <span class="text-slate-500 ml-1">N</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Controls Card (Light Theme) -->
                <div class="bg-white p-6 rounded-[24px] shadow-sm">
                    <h2 class="text-[10px] font-bold text-indigo-400 uppercase tracking-widest mb-5">Parameters</h2>
                    
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="massInput">Mass (m):</label>
                                <span id="massVal" class="text-sky-500 font-medium">2.0 kg</span>
                            </div>
                            <input type="range" id="massInput" min="0.5" max="5.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="radiusInput">Radius (r):</label>
                                <span id="radiusVal" class="text-indigo-500 font-medium">2.0 m</span>
                            </div>
                            <input type="range" id="radiusInput" min="1.0" max="4.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="velInput">Tangential Velocity (v):</label>
                                <span id="velVal" class="text-emerald-500 font-medium">3.0 m/s</span>
                            </div>
                            <input type="range" id="velInput" min="1.0" max="8.0" step="0.5" value="3.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                    </div>
                </div>

            </div>
        </div>
<?php
lab_shell_end('/js/circular-motion.js');
