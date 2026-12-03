<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lab_shell.php';

lab_shell_start(
    'buoyancy',
    "Archimedes' Principle - Physics Simulations Lab",
    'Grade 11 Ch.3',
    "Archimedes' Principle Lab",
    'Explore buoyant force, apparent weight, and object flotation dynamics.'
);
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-white p-6 sm:p-8 rounded-[24px] shadow-sm border border-slate-100 flex flex-col items-center">
                <!-- Normal White/Light Canvas Background -->
                <canvas id="simCanvas" width="700" height="350" class="w-full h-auto rounded-xl bg-slate-50 border border-slate-200 shadow-sm"></canvas>
                <div class="flex gap-4 mt-6 w-full justify-center">
                    <button id="submergeBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm py-2.5 px-6 rounded-xl shadow-lg shadow-indigo-100 transition">Release Object</button>
                    <button id="resetBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold text-sm py-2.5 px-6 rounded-xl transition">Reset</button>
                </div>
            </div>
            
            <div class="space-y-6">
                <div class="bg-[#1a1f2e] p-6 rounded-[24px] shadow-sm text-white">
                    <h2 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-5">Telemetry</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Buoyant Force:</span><div class="font-mono text-sm"><span id="statBuoyant" class="text-sky-400">0.0</span> N</div></div>
                        <div class="flex justify-between"><span class="text-sm text-slate-300">Apparent Weight:</span><div class="font-mono text-sm"><span id="statApparent" class="text-amber-400">0.0</span> N</div></div>
                        <div class="flex justify-between pt-2 border-t border-slate-700/50 mt-2"><span class="text-sm text-slate-300">Status:</span><div class="font-mono text-sm"><span id="statStatus" class="text-emerald-400 font-bold">Ready</span></div></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[24px] shadow-sm border border-slate-100">
                    <h2 class="text-[10px] font-bold text-indigo-500 uppercase tracking-widest mb-5">Controls & Materials</h2>
                    <div class="space-y-5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-2 uppercase tracking-wide">Example Materials</label>
                            <select id="materialSelect" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:outline-none focus:border-indigo-600">
                                <option value="custom">Custom Object</option>
                                <option value="wood" selected>Wood (Density: 600)</option>
                                <option value="ice">Ice (Density: 917)</option>
                                <option value="aluminum">Aluminum (Density: 2700)</option>
                                <option value="iron">Iron (Density: 7870)</option>
                            </select>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Object Mass:</label><span id="massVal" class="text-indigo-600 font-medium">2.0 kg</span></div>
                            <input type="range" id="massInput" min="0.5" max="10.0" step="0.5" value="2.0" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-2"><label class="text-slate-500">Object Density:</label><span id="densityVal" class="text-indigo-600 font-medium">600 kg/m³</span></div>
                            <input type="range" id="densityInput" min="200" max="8000" step="100" value="600" class="w-full h-1.5 bg-slate-200 rounded-lg appearance-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php
lab_shell_end('/js/buoyancy.js');
