<?php
$pageTitle = 'Help & Support';
$currentPage = 'help';

require_once '../config/database.php';
require_once '../includes/header.php';

require_once '../includes/sidebar_employee.php';
?>
        <div class="max-w-4xl mx-auto">
            <!-- Quick Links -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <a href="#faq" class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition text-center">
                    <div class="w-12 h-12 rounded-xl bg-brand-50 dark:bg-brand-500/10 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">FAQs</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Common questions answered</p>
                </a>
                
                <a href="#guides" class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition text-center">
                    <div class="w-12 h-12 rounded-xl bg-success-50 dark:bg-success-500/10 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">User Guides</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Step-by-step tutorials</p>
                </a>
                
                <a href="mailto:support@kagohc.com" class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 hover:border-brand-200 dark:hover:border-brand-800 transition text-center">
                    <div class="w-12 h-12 rounded-xl bg-warning-50 dark:bg-warning-500/10 flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-warning-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Contact Support</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Get help from our team</p>
                </a>
            </div>

            <!-- FAQs -->
            <div id="faq" class="bg-white rounded-2xl p-6 border border-gray-100 dark:bg-gray-800 dark:border-gray-700 mb-8">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-6">Frequently Asked Questions</h2>
                
                <div class="space-y-4" x-data="{ openFaq: null }">
                    <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button @click="openFaq = openFaq === 1 ? null : 1" class="w-full flex items-center justify-between p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium text-gray-900 dark:text-white">How do I set my goals?</span>
                            <svg :class="openFaq === 1 ? 'rotate-180' : ''" class="w-5 h-5 text-gray-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="openFaq === 1" x-collapse class="px-4 pb-4">
                            <p class="text-gray-600 dark:text-gray-400">Navigate to "My Goals" from the sidebar and click "New Goal". Fill in the details including title, description, category, and due date. Your goal will be sent to your manager for approval.</p>
                        </div>
                    </div>
                    
                    <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button @click="openFaq = openFaq === 2 ? null : 2" class="w-full flex items-center justify-between p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium text-gray-900 dark:text-white">How do I complete my self-assessment?</span>
                            <svg :class="openFaq === 2 ? 'rotate-180' : ''" class="w-5 h-5 text-gray-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="openFaq === 2" x-collapse class="px-4 pb-4">
                            <p class="text-gray-600 dark:text-gray-400">Go to "Self Assessment" from the sidebar. You'll see any active review cycles. Click "Start" or "Continue" to complete your assessment. Rate yourself on each metric and provide comments to support your ratings.</p>
                        </div>
                    </div>
                    
                    <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button @click="openFaq = openFaq === 3 ? null : 3" class="w-full flex items-center justify-between p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium text-gray-900 dark:text-white">How do I give feedback to a colleague?</span>
                            <svg :class="openFaq === 3 ? 'rotate-180' : ''" class="w-5 h-5 text-gray-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="openFaq === 3" x-collapse class="px-4 pb-4">
                            <p class="text-gray-600 dark:text-gray-400">Navigate to "Give Recognition" from the sidebar. Select the colleague you want to recognize, choose the type of feedback (praise, recognition, constructive, or suggestion), and write your message. You can choose to send it anonymously if preferred.</p>
                        </div>
                    </div>
                    
                    <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button @click="openFaq = openFaq === 4 ? null : 4" class="w-full flex items-center justify-between p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium text-gray-900 dark:text-white">What do the performance ratings mean?</span>
                            <svg :class="openFaq === 4 ? 'rotate-180' : ''" class="w-5 h-5 text-gray-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="openFaq === 4" x-collapse class="px-4 pb-4">
                            <div class="text-gray-600 dark:text-gray-400 space-y-2">
                                <p><strong>1 - Needs Improvement:</strong> Performance consistently below expectations</p>
                                <p><strong>2 - Developing:</strong> Performance sometimes meets expectations</p>
                                <p><strong>3 - Meets Expectations:</strong> Performance consistently meets expectations</p>
                                <p><strong>4 - Exceeds Expectations:</strong> Performance frequently exceeds expectations</p>
                                <p><strong>5 - Outstanding:</strong> Performance consistently exceeds expectations</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button @click="openFaq = openFaq === 5 ? null : 5" class="w-full flex items-center justify-between p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium text-gray-900 dark:text-white">How do I earn badges?</span>
                            <svg :class="openFaq === 5 ? 'rotate-180' : ''" class="w-5 h-5 text-gray-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div x-show="openFaq === 5" x-collapse class="px-4 pb-4">
                            <p class="text-gray-600 dark:text-gray-400">Badges are awarded based on your achievements and performance. Complete your goals on time, receive positive feedback, excel in your reviews, and contribute to your team to earn various badges. Check the "My Badges" page to see all available badges and what you've earned.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact HR -->
            <div class="bg-gradient-to-r from-brand-500 to-brand-700 rounded-2xl p-6 text-white text-center">
                <h3 class="text-xl font-semibold mb-2">Still need help?</h3>
                <p class="text-brand-100 mb-4">Our HR team is here to assist you with any questions</p>
                <a href="mailto:hr@kagohc.com" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-white text-brand-600 font-medium hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                    Contact HR
                </a>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>