<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, Loader2, Ticket } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{ eventId: string; eventTitle: string }>();

const open = ref(false);

const form = useForm({
    name: '',
    email: '',
});

function submit() {
    form.post(`/events/${props.eventId}/attendees`, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button size="lg" class="gap-2">
                <Ticket class="size-4" />
                Register interest
            </Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Register for {{ eventTitle }}</DialogTitle>
                <DialogDescription>
                    Add yourself to the attendee list. We'll email you a
                    confirmation and a reminder as the date nears.
                </DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="flex flex-col gap-2">
                    <Label for="reg-name">Name</Label>
                    <Input
                        id="reg-name"
                        v-model="form.name"
                        placeholder="Ada Lovelace"
                        autocomplete="name"
                    />
                    <p v-if="form.errors.name" class="text-xs text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>
                <div class="flex flex-col gap-2">
                    <Label for="reg-email">Email</Label>
                    <Input
                        id="reg-email"
                        v-model="form.email"
                        type="email"
                        placeholder="ada@example.com"
                        autocomplete="email"
                    />
                    <p
                        v-if="form.errors.email"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>

                <DialogFooter>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="gap-2"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="size-4 animate-spin"
                        />
                        <Check v-else class="size-4" />
                        Confirm registration
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
