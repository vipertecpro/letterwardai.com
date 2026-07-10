import { Check, ChevronsUpDown } from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { ScrollArea } from '@/components/ui/scroll-area';
import { cn } from '@/lib/utils';
import type { StudioChannel } from '@/types';

export function ChannelMultiSelect({
    channels,
    onChange,
    value,
}: {
    channels: StudioChannel[];
    onChange: (channels: string[]) => void;
    value: string[];
}) {
    function toggle(channel: string) {
        onChange(
            value.includes(channel)
                ? value.filter((item) => item !== channel)
                : [...value, channel],
        );
    }

    return (
        <Popover>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="h-auto min-h-9 w-full justify-between py-1.5"
                    aria-label="Select channels"
                >
                    <span className="flex min-w-0 flex-wrap gap-1">
                        {value.length > 0 ? (
                            value.map((channel) => (
                                <Badge key={channel} variant="secondary">
                                    {channel}
                                </Badge>
                            ))
                        ) : (
                            <span className="text-muted-foreground">
                                Select channels
                            </span>
                        )}
                    </span>
                    <ChevronsUpDown data-icon="inline-end" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-72 p-2">
                <p className="px-2 py-1.5 text-xs font-medium">
                    Publishing channels
                </p>
                <ScrollArea className="max-h-64">
                    <div className="flex flex-col gap-1">
                        {channels.map((channel) => {
                            const selected = value.includes(channel.name);

                            return (
                                <button
                                    key={channel.id}
                                    type="button"
                                    onClick={() => toggle(channel.name)}
                                    className={cn(
                                        'studio-focus-ring flex min-h-10 items-center gap-3 rounded-md px-2 text-left text-sm hover:bg-muted',
                                        selected && 'bg-muted',
                                    )}
                                >
                                    <Checkbox
                                        checked={selected}
                                        tabIndex={-1}
                                        aria-hidden="true"
                                    />
                                    <span className="min-w-0 flex-1 truncate">
                                        {channel.name}
                                    </span>
                                    {selected ? <Check /> : null}
                                </button>
                            );
                        })}
                    </div>
                </ScrollArea>
            </PopoverContent>
        </Popover>
    );
}
