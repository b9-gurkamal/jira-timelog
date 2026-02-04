<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Jira connection') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Use your own Jira account to see and log time for your tickets. Your email is used as the Jira login; add your Atlassian API token below.') }}
            <a href="https://id.atlassian.com/manage-profile/security/api-tokens" target="_blank" rel="noopener" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ __('Create API token') }}</a>
        </p>
    </header>

    <form method="post" action="{{ route('profile.jira-token.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="jira_api_token" :value="__('Jira API token')" />
            <x-text-input
                id="jira_api_token"
                name="jira_api_token"
                type="password"
                class="mt-1 block w-full"
                autocomplete="off"
                placeholder="{{ __('Paste token or leave blank to keep current') }}"
            />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                {{ __('Leave blank to keep your current token.') }}
            </p>
            <x-input-error class="mt-2" :messages="$errors->get('jira_api_token')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save token') }}</x-primary-button>

            @if (session('status') === 'jira-token-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600 dark:text-gray-400"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
