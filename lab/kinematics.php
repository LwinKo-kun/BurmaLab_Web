<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'kinematics',
    'Kinematic Motion & Graphs - Physics Simulations Lab',
    'Grade 10 Ch.2',
    'Kinematics & Motion Graphs',
    ''
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- Left Column: Canvas & Buttons -->
            <div class="lg:col-span-2 bg-white p-8 rounded-[24px] shadow-sm flex flex-col items-center">
                <canvas id="simCanvas" width="600" height="350" class="w-full max-w-[600px] rounded-xl"></canvas>
                
                <div class="flex gap-4 mt-8 w-full justify-center">
                    <button id="startBtn" class="bg-indigo-500 hover:bg-indigo-600 text-white font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Start Run</button>
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-medium text-sm py-2.5 px-6 rounded-xl transition-colors">Reset</button>
                </div>
            </div>
            
            <!-- Right Column: Telemetry & Controls -->
            <div class="space-y-6">
                
                <!-- Telemetry Card (Dark Theme) -->
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Live Motion Status</h2>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Time (t):</span>
                            <div class="font-mono text-sm">
                                <span id="statTime" class="text-emerald-400 font-semibold">0.00</span> <span class="text-slate-500 ml-2">s</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Displacement (s):</span>
                            <div class="font-mono text-sm">
                                <span id="statDisp" class="text-amber-400 font-semibold">0.0</span> <span class="text-slate-500 ml-2">m</span>
                            </div>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-slate-300">Velocity (v):</span>
                            <div class="font-mono text-sm">
                                <span id="statVel" class="text-sky-400 font-semibold">0.0</span> <span class="text-slate-500 ml-2">m/s</span>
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
                                <label class="text-slate-500" for="uInput">Initial Velocity (u):</label>
                                <span id="uVal" class="text-indigo-600 font-medium">2.0 m/s</span>
                            </div>
                            <input type="range" id="uInput" min="0" max="15" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-3">
                                <label class="text-slate-500" for="aInput">Acceleration (a):</label>
                                <span id="aVal" class="text-indigo-600 font-medium">1.5 m/s²</span>
                            </div>
                            <input type="range" id="aInput" min="-5" max="5" step="0.5" value="1.5" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none cursor-pointer">
                        </div>
                    </div>
                </div>

            </div>
        </div>
<?php
lab_shell_end('/js/kinematics.js');
